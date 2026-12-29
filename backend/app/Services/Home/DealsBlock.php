<?php

namespace App\Services\Home;

use App\Http\Resources\ProductCardResource;
use App\Services\Catalog\ProductSearch;

/** The products in stock with the biggest discount. */
class DealsBlock implements BlockContent
{
    public function __construct(private ProductSearch $search) {}

    public function items(): array
    {
        // Half a percent is the smallest discount that a card shows: it rounds to 1%.
        $products = $this->search->inStock()
            ->whereRaw('stock.price_cents <= products.list_price_cents * 0.995')
            ->orderByRaw('stock.price_cents::numeric / products.list_price_cents')
            ->orderBy('products.id')
            ->limit(10)
            ->get();

        return ProductCardResource::collection($products)->resolve();
    }
}
