<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductKey;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** Finds products for the store: filters, search by name, sorting and pages. */
class ProductSearch
{
    public const SORTS = ['popular', 'price_asc', 'price_desc', 'newest'];

    private const PER_PAGE = 20;

    /**
     * One page of products. "with" loads all platforms in one query and all regions in another,
     * so the number of queries does not depend on the number of products.
     */
    public function page(array $filters): LengthAwarePaginator
    {
        $query = $this->filter($filters)->with(['platform', 'region']);

        // "nulls last" keeps sold-out products, which have no price, at the end.
        match ($filters['sort'] ?? 'popular') {
            'price_asc' => $query->orderByRaw('stock.price_cents asc nulls last'),
            'price_desc' => $query->orderByRaw('stock.price_cents desc nulls last'),
            'newest' => $query->orderByRaw('products.release_date desc nulls last'),
            default => $query->orderByDesc('products.sold_count'),
        };

        // The id settles ties, so no product appears on two pages.
        return $query->orderBy('products.id')->paginate(self::PER_PAGE);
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

    /** One product with its current price, or null. */
    public function find(string $slug): ?Product
    {
        return $this->filter([])->with(['platform', 'region', 'genre'])->firstWhere('products.slug', $slug);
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
            $this->matchWords($query, $filters['q']);
        }

        return $query;
    }

    /** Every word must appear somewhere in the search text, whole or in part. Typos are handled in phase 6. */
    private function matchWords(Builder $query, string $text): void
    {
        $words = SearchText::normalise($text);

        // Only symbols, such as "!!!": there is nothing to look for, so nothing matches.
        if ($words === '') {
            $query->whereRaw('false');

            return;
        }

        foreach (explode(' ', $words) as $word) {
            $query->whereLike('products.search_text', "%{$word}%", caseSensitive: true);
        }
    }
}
