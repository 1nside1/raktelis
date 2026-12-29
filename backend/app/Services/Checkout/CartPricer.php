<?php

namespace App\Services\Checkout;

use App\Models\Offer;

/** Works out what a cart costs right now. The browser sends only offer ids and quantities. */
class CartPricer
{
    public const MAX_OFFERS = 10; // different offers in one cart

    public const MAX_QUANTITY = 5; // keys of one offer

    /**
     * @param  array<int, array{offer_id: int, quantity: int}>  $items
     * @return array{lines: array<int, array<string, mixed>>, item_count: int, total_cents: int}
     */
    public function quote(array $items): array
    {
        $offers = Offer::whereKey(array_column($items, 'offer_id'))
            ->where('is_active', true)
            ->withCount(['keys as stock' => fn ($keys) => $keys->available()])
            ->with(['seller', 'product'])
            ->get()
            ->keyBy('id');

        $lines = array_map(
            fn (array $item) => $this->line((int) $item['offer_id'], (int) $item['quantity'], $offers->get($item['offer_id'])),
            $items,
        );

        return [
            'lines' => $lines,
            'item_count' => array_sum(array_column($lines, 'quantity')),
            'total_cents' => array_sum(array_column($lines, 'total_cents')),
        ];
    }

    /** One line. Sold out means quantity 0 and no price. An offer that no longer exists has no product either. */
    private function line(int $offerId, int $wanted, ?Offer $offer): array
    {
        $available = min($offer->stock ?? 0, self::MAX_QUANTITY);
        $quantity = min($wanted, $available);

        return [
            'offer_id' => $offerId,
            'product' => $offer ? [
                'slug' => $offer->product->slug,
                'title' => $offer->product->title,
                'name' => $offer->product->name,
                'cover_url' => $offer->product->cover_url,
            ] : null,
            'seller' => $offer?->seller->name,
            'price_cents' => $available > 0 ? $offer->price_cents : null,
            'quantity' => $quantity,
            'max_quantity' => $available,
            'total_cents' => $quantity * ($offer->price_cents ?? 0),
        ];
    }
}
