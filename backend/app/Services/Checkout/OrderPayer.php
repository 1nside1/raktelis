<?php

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductKey;
use App\Services\Payment\PaymentProvider;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Ends an order: paid, failed or cancelled. An order that has already ended or expired is returned as it is,
 * so a second click changes nothing.
 */
class OrderPayer
{
    public function __construct(private PaymentProvider $provider) {}

    public function pay(Order $order, PaymentMethod $method): Order
    {
        return $this->change($order, function (Order $order) use ($method) {
            $this->checkKeys($order);

            // Inside the transaction, which is safe only because this provider moves no money.
            $approved = $this->provider->charge($method, $order->total_cents);

            Payment::create([
                'order_id' => $order->id,
                'method' => $method,
                'status' => $approved ? 'approved' : 'declined',
                'amount_cents' => $order->total_cents,
            ]);

            if (! $approved) {
                $this->releaseKeys($order);
                $order->update(['status' => OrderStatus::Failed]);

                return;
            }

            $this->keysOf($order)->update(['sold_at' => now(), 'reserved_until' => null]);
            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        });
    }

    public function cancel(Order $order): Order
    {
        return $this->change($order, function (Order $order) {
            $this->releaseKeys($order);
            $order->update(['status' => OrderStatus::Cancelled]);
        });
    }

    /** Locks the order and then its offers, and runs the change only if the order can still be paid. */
    private function change(Order $order, Closure $change): Order
    {
        return DB::transaction(function () use ($order, $change) {
            // Read again: another request may have ended the order while we waited for the lock.
            $order = Order::whereKey($order->id)->lockForUpdate()->sole();
            Offer::whereKey($order->items()->pluck('offer_id'))->orderBy('id')->lockForUpdate()->get();

            // Checked after all the waiting. Nobody else can take these keys now, because we hold the offers.
            if ($order->currentStatus() === OrderStatus::Pending) {
                $change($order);
            }

            return $order;
        });
    }

    /** Must hold exactly the ordered keys. If not, the error undoes the whole transaction and nothing is charged. */
    private function checkKeys(Order $order): void
    {
        $items = $order->items()
            ->withCount(['keys' => fn ($keys) => $keys->whereNull('sold_at')->whereColumn('product_keys.offer_id', 'order_items.offer_id')])
            ->get();

        foreach ($items as $item) {
            if ($item->keys_count !== $item->quantity) {
                throw new RuntimeException("Order {$order->id} holds {$item->keys_count} keys instead of {$item->quantity} for item {$item->id}.");
            }
        }
    }

    private function releaseKeys(Order $order): void
    {
        $this->keysOf($order)->update(['order_item_id' => null, 'reserved_until' => null]);
    }

    private function keysOf(Order $order)
    {
        return ProductKey::whereIn('order_item_id', $order->items()->pluck('id'))->whereNull('sold_at');
    }
}
