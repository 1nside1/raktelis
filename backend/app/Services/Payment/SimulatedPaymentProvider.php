<?php

namespace App\Services\Payment;

use App\Enums\PaymentMethod;

/** Moves no money. The chosen method decides the answer. */
class SimulatedPaymentProvider implements PaymentProvider
{
    public function charge(PaymentMethod $method, int $amountCents): bool
    {
        return $method !== PaymentMethod::DeclinedCard;
    }
}
