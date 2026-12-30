<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\OrderItem;

/** The only place where product keys leave the server, and only for a paid order. */
class OrderWithKeysResource extends OrderResource
{
    /** @return array<string, mixed> */
    protected function item(OrderItem $item): array
    {
        return [
            ...parent::item($item),
            // Reading "code" decrypts it.
            'keys' => $this->status === OrderStatus::Paid ? $item->keys->pluck('code')->all() : [],
        ];
    }
}
