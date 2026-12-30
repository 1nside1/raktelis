<?php

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Models\Offer;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Turns a cart into an order and reserves its keys. */
class OrderPlacer
{
    public const RESERVED_MINUTES = 15;

    public function __construct(private CartPricer $pricer) {}

    /**
     * Placing the same cart again with the same token returns the first order.
     *
     * @param  array<int, array{offer_id: int, quantity: int}>  $items
     * @param  int  $shownTotal  what the buyer saw, only to notice a changed price
     */
    public function place(User $user, string $token, array $items, int $shownTotal): Order
    {
        // Everyone locks and changes offers from the lowest id to the highest, so nobody waits in a circle.
        $items = collect($items)->sortBy('offer_id')->values()->all();

        try {
            // "attempts" runs it again if Postgres stops it because of a deadlock with something else,
            // such as the seeder.
            return DB::transaction(function () use ($user, $token, $items, $shownTotal) {
                // Another order for the same offer waits on this line until we are done.
                Offer::whereKey(array_column($items, 'offer_id'))->orderBy('id')->lockForUpdate()->get();

                return $this->existingOrder($user, $token, $items)
                    ?? $this->newOrder($user, $token, $items, $shownTotal);
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $error) {
            // Two requests used one token for carts without a common offer, so they did not wait for each
            // other above. The other request won. Its order is saved now, so it can be compared.
            return $this->existingOrder($user, $token, $items) ?? throw $error;
        }
    }

    /** The order that was made with this token. The same token with another cart is refused. */
    private function existingOrder(User $user, string $token, array $items): ?Order
    {
        $order = $user->orders()->firstWhere('checkout_token', $token);

        if (! $order) {
            return null;
        }

        $ordered = $order->items()->pluck('quantity', 'offer_id')->sortKeys()->all();
        $wanted = array_map(intval(...), array_column($items, 'quantity', 'offer_id'));

        if ($ordered !== $wanted) {
            throw new CheckoutConflict('token', 'This checkout was already used for a different cart. Try again.', $order->id);
        }

        return $order;
    }

    private function newOrder(User $user, string $token, array $items, int $shownTotal): Order
    {
        $this->checkLimit($user, $items);

        // A separate query after the lock. The locking query itself could still see the stock from before the wait.
        $quote = $this->pricer->quote($items);
        $this->checkStock($user, $items, $quote['lines']);

        if ($quote['total_cents'] !== $shownTotal) {
            throw new CheckoutConflict('price', 'The price has changed. Check the new total and place the order again.');
        }

        $expiresAt = now()->addMinutes(self::RESERVED_MINUTES)->startOfSecond();

        $order = $user->orders()->create([
            'checkout_token' => $token,
            'status' => OrderStatus::Pending,
            'total_cents' => $quote['total_cents'],
            'expires_at' => $expiresAt,
        ]);

        foreach ($quote['lines'] as $line) {
            $item = $order->items()->create([
                'offer_id' => $line['offer_id'],
                'product_name' => $line['product']['name'],
                'seller_name' => $line['seller'],
                'unit_price_cents' => $line['price_cents'],
                'quantity' => $line['quantity'],
            ]);

            $keyIds = ProductKey::where('offer_id', $line['offer_id'])->available()
                ->orderBy('id')->limit($line['quantity'])->pluck('id');
            $reserved = ProductKey::whereKey($keyIds)->update(['order_item_id' => $item->id, 'reserved_until' => $expiresAt]);

            if ($reserved !== $line['quantity']) {
                throw new RuntimeException("Reserved {$reserved} keys instead of {$line['quantity']} for offer {$line['offer_id']}.");
            }
        }

        return $order;
    }

    /** At most 5 keys of one offer, counting the buyer's other unpaid orders. */
    private function checkLimit(User $user, array $items): void
    {
        $held = ProductKey::whereIn('offer_id', array_column($items, 'offer_id'))
            ->whereNull('sold_at')
            ->where('reserved_until', '>', now())
            ->whereHas('orderItem.order', fn ($orders) => $orders->where('user_id', $user->id))
            ->toBase()->selectRaw('offer_id, count(*) as keys')->groupBy('offer_id')->pluck('keys', 'offer_id');

        foreach ($items as $item) {
            if ($item['quantity'] + ($held[$item['offer_id']] ?? 0) > CartPricer::MAX_QUANTITY) {
                throw new CheckoutConflict(
                    'limit',
                    'You can reserve at most '.CartPricer::MAX_QUANTITY.' keys of one offer, and an unpaid order of yours already holds some. Pay or cancel it first.',
                    $this->unpaidOrderId($user, $items),
                );
            }
        }
    }

    private function checkStock(User $user, array $items, array $lines): void
    {
        foreach ($items as $index => $item) {
            if ($lines[$index]['quantity'] < $item['quantity']) {
                $orderId = $this->unpaidOrderId($user, $items);

                throw new CheckoutConflict('stock', $orderId
                    ? 'There are not enough keys left. An unpaid order of yours holds some of them.'
                    : 'Something in your cart has just sold out, or fewer keys are left. Check your cart.', $orderId);
            }
        }
    }

    /** The buyer's own unpaid order that holds keys of these offers, so the page can link to it. */
    private function unpaidOrderId(User $user, array $items): ?string
    {
        return $user->orders()
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '>', now())
            ->whereHas('items', fn ($query) => $query->whereIn('offer_id', array_column($items, 'offer_id')))
            ->latest()->value('id');
    }
}
