<?php

namespace App\Services\Home;

use App\Http\Resources\ProductCardResource;
use App\Services\Catalog\ProductSearch;

/** The most sold gift cards that are in stock. */
class GiftCardsBlock implements BlockContent
{
    public function __construct(private ProductSearch $search) {}

    public function items(): array
    {
        $products = $this->search->inStock(['type' => 'gift_card'])
            ->orderByDesc('products.sold_count')
            ->orderBy('products.id')
            ->limit(10)
            ->get();

        return ProductCardResource::collection($products)->resolve();
    }
}
