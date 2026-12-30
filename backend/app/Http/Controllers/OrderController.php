<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\PayOrderRequest;
use App\Http\Requests\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\OrderWithKeysResource;
use App\Models\Order;
use App\Services\Checkout\OrderPayer;
use App\Services\Checkout\OrderPlacer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Orders are always looked up among the signed-in user's own. Another user's order gives 404. */
class OrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $request->user()->orders()->with(OrderResource::WITH)->latest()->latest('id')->paginate(10)
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $order = $request->user()->orders()->with([...OrderResource::WITH, 'items.keys'])->findOrFail($id);

        // no-store: the browser must not keep a copy of the keys.
        return (new OrderWithKeysResource($order))->response()->header('Cache-Control', 'no-store');
    }

    /** Did "Place order" work? The cart asks this after a lost connection or a reload. */
    public function byToken(Request $request, string $token): OrderResource
    {
        return $this->answer($request->user()->orders()->where('checkout_token', $token)->firstOrFail());
    }

    public function store(PlaceOrderRequest $request, OrderPlacer $placer): OrderResource
    {
        return $this->answer($placer->place(
            $request->user(),
            $request->validated('checkout_token'),
            $request->validated('items'),
            (int) $request->validated('shown_total_cents'),
        ));
    }

    public function pay(PayOrderRequest $request, string $id, OrderPayer $payer): OrderResource
    {
        return $this->answer($payer->pay(
            $request->user()->orders()->findOrFail($id),
            PaymentMethod::from($request->validated('method')),
        ));
    }

    public function cancel(Request $request, string $id, OrderPayer $payer): OrderResource
    {
        return $this->answer($payer->cancel($request->user()->orders()->findOrFail($id)));
    }

    private function answer(Order $order): OrderResource
    {
        return new OrderResource($order->load(OrderResource::WITH));
    }
}
