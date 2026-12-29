<?php

namespace App\Enums;

/** The same three values are allowed by the "type" column of the products table. */
enum ProductType: string
{
    case Game = 'game';
    case GiftCard = 'gift_card';
    case TopUp = 'top_up';

    public function label(): string
    {
        return match ($this) {
            self::Game => 'Games',
            self::GiftCard => 'Gift cards',
            self::TopUp => 'Top-ups',
        };
    }
}
