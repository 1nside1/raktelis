<?php

namespace App\Services\Checkout;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

/**
 * The order cannot be placed as the buyer asked. Laravel turns this into status 409 by calling render().
 * It is a normal answer, not a bug, so ShouldntReport keeps it out of the log.
 */
class CheckoutConflict extends Exception implements ShouldntReport
{
    /**
     * @param  string  $reason  limit, stock, price or token
     * @param  string|null  $orderId  the buyer's own unpaid order that holds some of these keys
     */
    public function __construct(public readonly string $reason, string $message, public readonly ?string $orderId = null)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(
            ['message' => $this->getMessage(), 'reason' => $this->reason, 'order_id' => $this->orderId],
            JsonResponse::HTTP_CONFLICT,
        );
    }
}
