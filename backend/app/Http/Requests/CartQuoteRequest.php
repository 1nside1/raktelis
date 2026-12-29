<?php

namespace App\Http\Requests;

use App\Services\Checkout\CartPricer;
use Illuminate\Foundation\Http\FormRequest;

/** The cart lives in the browser, where anyone can edit it. So every id and quantity is checked here. */
class CartQuoteRequest extends FormRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'items' => ['present', 'list', 'max:'.CartPricer::MAX_OFFERS],
            'items.*.offer_id' => ['required', 'integer', 'min:1', 'max:'.PHP_INT_MAX, 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartPricer::MAX_QUANTITY],
        ];
    }
}
