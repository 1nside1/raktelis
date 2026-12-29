<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What one product card needs.
 *
 * @mixin Product
 */
class ProductCardResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $discount = $this->discountPercent($this->price_cents);

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'name' => $this->name,
            'cover_url' => $this->cover_url,
            'platform' => $this->platform->name,
            'region' => ['slug' => $this->region->slug, 'name' => $this->region->name],
            'price_cents' => $this->price_cents, // null means sold out
            'offer_id' => $this->offer_id, // the offer with this price, for "Add to cart"
            'list_price_cents' => $discount ? $this->list_price_cents : null,
            'discount_percent' => $discount,
        ];
    }
}
