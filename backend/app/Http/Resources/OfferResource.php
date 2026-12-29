<?php

namespace App\Http\Resources;

use App\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row in the list of offers on the product page.
 *
 * @mixin Offer
 */
class OfferResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $discount = $this->product->discountPercent($this->price_cents);

        return [
            'id' => $this->id,
            'price_cents' => $this->price_cents,
            'list_price_cents' => $discount ? $this->product->list_price_cents : null,
            'discount_percent' => $discount,
            'stock' => $this->stock,
            'seller' => [
                'name' => $this->seller->name,
                'rating' => (float) $this->seller->rating, // Postgres sends decimals as text
                'sales_count' => $this->seller->sales_count,
                'is_verified' => $this->seller->is_verified,
            ],
        ];
    }
}
