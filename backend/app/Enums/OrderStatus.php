<?php

namespace App\Enums;

/** Every order starts as pending. Paid, failed and cancelled are final. */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed'; // the payment was declined
    case Cancelled = 'cancelled';
    case Expired = 'expired'; // never stored: a pending order whose time is over
}
