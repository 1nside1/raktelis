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
        $discount = $this->discountPercent();

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'name' => $this->name,
            'cover_url' => $this->cover_url,
            'platform' => $this->platform->name,
            'region' => ['slug' => $this->region->slug, 'name' => $this->region->name],
            'price_cents' => $this->price_cents, // null means sold out
            'list_price_cents' => $discount ? $this->list_price_cents : null,
            'discount_percent' => $discount,
        ];
    }

    /** Null unless the list price is really higher than the current price. */
    private function discountPercent(): ?int
    {
        if ($this->price_cents === null || $this->list_price_cents <= $this->price_cents) {
            return null;
        }

        // Less than half a percent rounds to 0. "-0%" helps nobody, so that is null too.
        return (int) round(100 - $this->price_cents * 100 / $this->list_price_cents) ?: null;
    }
}
