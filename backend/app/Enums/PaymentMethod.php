<?php

namespace App\Enums;

/** Pretend ways to pay. None of them asks for real payment details. */
enum PaymentMethod: string
{
    case Card = 'demo_card';
    case Wallet = 'demo_wallet';
    case DeclinedCard = 'demo_declined_card'; // for trying out a declined payment
}
