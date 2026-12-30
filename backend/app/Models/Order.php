<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property OrderStatus $status
 * @property Carbon $expires_at
 */
#[Fillable(['user_id', 'checkout_token', 'status', 'total_cents', 'expires_at', 'paid_at'])]
class Order extends Model
{
    use HasUuids;

    public const UPDATED_AT = null; // the table has only created_at

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => OrderStatus::class, 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * The one rule for "expired". Everything that shows or changes an order asks this method.
     * now() is PHP's clock, read at this moment. Postgres's own now() would stay at the start of the
     * transaction, so an order could expire during a wait for a lock without us noticing.
     */
    public function currentStatus(): OrderStatus
    {
        $timeIsOver = $this->expires_at->lessThanOrEqualTo(now());

        return $this->status === OrderStatus::Pending && $timeIsOver ? OrderStatus::Expired : $this->status;
    }
}
