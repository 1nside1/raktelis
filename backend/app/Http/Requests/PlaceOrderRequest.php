<?php

namespace App\Http\Requests;

/** The same cart rules as for a quote, plus the token and the total the buyer saw. */
class PlaceOrderRequest extends CartQuoteRequest
{
    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'items' => ['required', ...array_diff(parent::rules()['items'], ['present'])],
            'checkout_token' => ['required', 'uuid'],
            'shown_total_cents' => ['required', 'integer'], // only compared, never used as the price
        ];
    }
}
