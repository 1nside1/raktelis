<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One answer from the payment provider: approved or declined. */
#[Fillable(['order_id', 'method', 'status', 'amount_cents'])]
class Payment extends Model
{
    public const UPDATED_AT = null; // the table has only created_at

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['method' => PaymentMethod::class];
    }
}
