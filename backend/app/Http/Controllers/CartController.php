<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartQuoteRequest;
use App\Services\Checkout\CartPricer;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    /** Current prices and stock for the cart in the browser. */
    public function quote(CartQuoteRequest $request, CartPricer $pricer): JsonResponse
    {
        return response()->json($pricer->quote($request->validated('items')));
    }
}
