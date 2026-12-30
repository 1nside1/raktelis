<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['offer_id', 'code', 'order_item_id', 'reserved_until', 'sold_at'])]
#[Hidden(['code'])]
#[WithoutTimestamps]
class ProductKey extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['code' => 'encrypted', 'reserved_until' => 'datetime', 'sold_at' => 'datetime'];
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * The one rule for "in stock": not sold, and not reserved right now.
     * Use it as ProductKey::available().
     *
     * @param  Builder<ProductKey>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereNull('sold_at')->where(
            fn (Builder $query) => $query->whereNull('reserved_until')->orWhere('reserved_until', '<=', now())
        );
    }
}
