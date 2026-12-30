<?php

namespace App\Services\Catalog;

use App\Enums\MatchKind;
use App\Models\Product;
use App\Models\ProductKey;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Finds products for the store: filters, search by name, sorting and pages. */
class ProductSearch
{
    public const SORTS = ['popular', 'price_asc', 'price_desc', 'newest'];

    private const PER_PAGE = 20;

    /** @var array<string, TextMatch> the search texts of this request, so each one is worked out only once */
    private array $textMatches = [];

    /** One page of products. */
    public function page(array $filters): LengthAwarePaginator
    {
        return $this->sorted($filters)->paginate(self::PER_PAGE);
    }

    /**
     * Products that match the filters, in the chosen order. Without a choice, a search puts the best match first,
     * and the store the most popular. "with" loads all platforms in one query and all regions in another, so the
     * number of queries does not depend on the number of products.
     *
     * @return Builder<Product>
     */
    public function sorted(array $filters): Builder
    {
        $query = $this->filter($filters)->with(['platform', 'region']);

        // "nulls last" keeps sold-out products, which have no price, at the end.
        match ($filters['sort'] ?? (isset($filters['q']) ? 'best_match' : 'popular')) {
            'price_asc' => $query->orderByRaw('stock.price_cents asc nulls last'),
            'price_desc' => $query->orderByRaw('stock.price_cents desc nulls last'),
            'newest' => $query->orderByRaw('products.release_date desc nulls last'),
            'popular' => $query->orderByDesc('products.sold_count'),
            'best_match' => $this->textMatch($filters['q'])->sort($query),
        };

        // The id settles ties, so no product appears on two pages.
        return $query->orderBy('products.id');
    }

    /** Whether this text was found directly, only by forgiving typos, or not at all. The filters do not count. */
    public function matchKind(string $text): MatchKind
    {
        return $this->textMatch($text)->kind;
    }

    private function textMatch(string $text): TextMatch
    {
        return $this->textMatches[$text] ??= new TextMatch($text);
    }

    /**
     * The same without sold-out products, with everything a card needs. For the homepage.
     *
     * @return Builder<Product>
     */
    public function inStock(array $filters = []): Builder
    {
        return $this->filter($filters)->whereNotNull('stock.price_cents')->with(['platform', 'region']);
    }

    /** One product with its current price and the number of its other versions, or null. */
    public function find(string $slug): ?Product
    {
        // The same rule as versions() below, counted inside the same query.
        $versions = Product::from('products as others')
            ->selectRaw('count(*)')
            ->whereColumn('others.title', 'products.title')
            ->whereColumn('others.id', '!=', 'products.id');

        return $this->filter([])
            ->addSelect(['versions_count' => $versions])
            ->with(['platform', 'region', 'genre'])
            ->firstWhere('products.slug', $slug);
    }

    /**
     * The other products with the same title: the same game on another platform or in another region.
     * Cheapest first, sold out last.
     *
     * @return Collection<int, Product>
     */
    public function versions(Product $product): Collection
    {
        return $this->sorted(['sort' => 'price_asc'])
            ->where('products.title', $product->title)
            ->whereKeyNot($product->id)
            ->get();
    }

    /**
     * Products that match the filters, each with its current price_cents and the offer_id that has this price.
     *
     * @return Builder<Product>
     */
    public function filter(array $filters): Builder
    {
        // The price of a product is its cheapest active offer that has an available key.
        // "distinct on" keeps the first row of each product, and the sorting puts the cheapest first.
        $stock = ProductKey::available()
            ->join('offers', 'offers.id', '=', 'product_keys.offer_id')
            ->where('offers.is_active', true)
            ->selectRaw('distinct on (offers.product_id) offers.product_id, offers.price_cents, offers.id as offer_id')
            ->orderBy('offers.product_id')
            ->orderBy('offers.price_cents')
            ->orderBy('offers.id');

        // A left join keeps sold-out products. Their price_cents is null.
        $query = Product::query()
            ->leftJoinSub($stock, 'stock', 'stock.product_id', '=', 'products.id')
            ->select('products.*', 'stock.price_cents', 'stock.offer_id');

        foreach (['platform', 'region', 'genre'] as $name) {
            if (isset($filters[$name])) {
                $query->whereIn("products.{$name}_id", fn ($ids) => $ids->select('id')
                    ->from("{$name}s")
                    ->whereIn('slug', explode(',', $filters[$name])));
            }
        }

        if (isset($filters['type'])) {
            $query->whereIn('products.type', explode(',', $filters['type']));
        }

        // Comparing with null is never true, so a price filter also leaves out sold-out products.
        if (isset($filters['min_price'])) {
            $query->where('stock.price_cents', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('stock.price_cents', '<=', $filters['max_price']);
        }

        if (isset($filters['q'])) {
            $this->textMatch($filters['q'])->filter($query);
        }

        return $query;
    }
}
