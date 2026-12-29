<?php

namespace App\Services\Catalog;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/** The offers a buyer can choose from on the product page. */
class ProductOffers
{
    /**
     * Active offers with an available key, cheapest first. "stock" is the number of available keys.
     *
     * @return Collection<int, Offer>
     */
    public function available(Product $product): Collection
    {
        return Offer::where('product_id', $product->id)
            ->where('is_active', true)
            ->whereHas('keys', fn ($keys) => $keys->available())
            ->withCount(['keys as stock' => fn ($keys) => $keys->available()])
            ->with(['seller', 'product'])
            ->orderBy('price_cents')
            ->orderBy('id')
            ->get();
    }
}
