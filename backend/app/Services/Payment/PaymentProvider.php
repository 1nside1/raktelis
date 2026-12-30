<?php

namespace App\Services\Payment;

use App\Enums\PaymentMethod;

/** What checkout needs from a payment company. Checkout does not know that ours is pretend. */
interface PaymentProvider
{
    /** Returns true when the payment is approved, and false when it is declined. */
    public function charge(PaymentMethod $method, int $amountCents): bool;
}
