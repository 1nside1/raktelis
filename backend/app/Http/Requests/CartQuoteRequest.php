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
        $items = ['present', 'list', 'max:'.CartPricer::MAX_OFFERS];

        // Too many lines: refuse the cart at once, because checking thousands of lines takes seconds.
        if (is_array($this->input('items')) && count($this->input('items')) > CartPricer::MAX_OFFERS) {
            return ['items' => $items];
        }

        return [
            'items' => $items,
            'items.*.offer_id' => ['required', 'integer', 'min:1', 'max:'.PHP_INT_MAX, 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.CartPricer::MAX_QUANTITY],
        ];
    }
}
