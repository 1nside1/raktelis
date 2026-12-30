<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An order for its owner. Without its keys: only OrderWithKeysResource adds those.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /** The relations this resource reads. */
    public const WITH = ['items.offer.product.platform'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $status = $this->currentStatus();

        return [
            'id' => $this->id,
            'checkout_token' => $this->checkout_token, // lets the browser recognise the order of its cart
            'status' => $status->value,
            'total_cents' => $this->total_cents,
            'created_at' => $this->created_at->toIso8601ZuluString(),
            // Seconds instead of a time, so a wrong clock on the buyer's computer does not matter.
            'seconds_left' => $status === OrderStatus::Pending ? (int) ceil(now()->diffInSeconds($this->expires_at)) : 0,
            'items' => $this->items->map($this->item(...))->all(),
        ];
    }

    /** @return array<string, mixed> */
    protected function item(OrderItem $item): array
    {
        $product = $item->offer->product;

        return [
            'offer_id' => $item->offer_id,
            'name' => $item->product_name,
            'seller' => $item->seller_name,
            'unit_price_cents' => $item->unit_price_cents,
            'quantity' => $item->quantity,
            'total_cents' => $item->unit_price_cents * $item->quantity,
            'product' => [
                'slug' => $product->slug,
                'title' => $product->title,
                'cover_url' => $product->cover_url,
                'platform' => $product->platform->name,
                'platform_slug' => $product->platform->slug,
            ],
        ];
    }
}
