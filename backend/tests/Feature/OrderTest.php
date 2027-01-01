<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use App\Services\Payment\PaymentProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\CreatesProducts;
use Tests\TestCase;

/** Checkout through the API, one request after another. Requests at the same moment are in CheckoutRaceTest. */
class OrderTest extends TestCase
{
    use CreatesProducts, RefreshDatabase;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buyer = User::factory()->create();
        $this->actingAs($this->buyer);
    }

    // Placing an order

    public function test_an_order_reserves_the_keys_for_fifteen_minutes_and_copies_names_and_prices(): void
    {
        $this->freezeSecond();
        $offer = $this->offer('Portal', 550, keys: 3);

        $answer = $this->place([$offer->id => 2], 1100)->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_cents', 1100)
            ->assertJsonPath('data.seconds_left', 900);

        $this->assertSame(1, $offer->keys()->available()->count());
        $this->assertSame(2, ProductKey::where('reserved_until', now()->addMinutes(15))->whereNotNull('order_item_id')->count());

        // Later changes in the catalog do not change the order.
        $offer->update(['price_cents' => 9999]);
        $offer->product->update(['name' => 'New name']);
        $this->show($answer)->assertJsonPath('data.items.0.name', 'Portal')->assertJsonPath('data.items.0.unit_price_cents', 550)
            ->assertJsonPath('data.items.0.total_cents', 1100)->assertJsonPath('data.total_cents', 1100);
    }

    public function test_the_same_token_returns_the_first_order_even_when_price_and_stock_have_changed(): void
    {
        $offer = $this->offer('Portal', 500, keys: 1);
        $token = (string) Str::uuid();

        $first = $this->place([$offer->id => 1], 500, $token)->assertCreated();
        $offer->update(['price_cents' => 700]);
        $second = $this->place([$offer->id => 1], 500, $token)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::count());
        $this->getJson("/api/orders/by-token/{$token}")->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
    }

    public function test_the_same_token_with_another_cart_gets_409_and_changes_nothing(): void
    {
        $portal = $this->offer('Portal', 500, keys: 3);
        $doom = $this->offer('Doom', 700, keys: 3);
        $token = (string) Str::uuid();
        $order = $this->place([$portal->id => 1], 500, $token)->json('data.id');

        foreach ([[[$doom->id => 1], 700], [[$portal->id => 2], 1000], [[$portal->id => 1, $doom->id => 1], 1200]] as [$cart, $total]) {
            $this->place($cart, $total, $token)->assertConflict()->assertJson(['reason' => 'token', 'order_id' => $order]);
        }

        $this->assertSame(1, Order::count());
        $this->assertSame(1, ProductKey::whereNotNull('reserved_until')->count());
    }

    public function test_two_users_can_have_the_same_token(): void
    {
        $offer = $this->offer('Portal', 500, keys: 2);
        $token = (string) Str::uuid();

        $this->place([$offer->id => 1], 500, $token)->assertCreated();
        $this->actingAs(User::factory()->create());
        $this->getJson("/api/orders/by-token/{$token}")->assertNotFound();
        $this->place([$offer->id => 1], 500, $token)->assertCreated();
    }

    public function test_a_changed_price_gets_409_and_nothing_is_saved(): void
    {
        $offer = $this->offer('Portal', 500);
        $offer->update(['price_cents' => 700]);
        $token = (string) Str::uuid();

        $this->place([$offer->id => 1], 500, $token)->assertConflict()->assertJson(['reason' => 'price']);
        $this->assertSame(0, Order::count());
        $this->assertSame(1, $offer->keys()->available()->count());

        // The token was not used up, so the buyer can accept the new price.
        $this->place([$offer->id => 1], 700, $token)->assertCreated();
    }

    public function test_sold_out_switched_off_unknown_and_too_few_keys_get_409(): void
    {
        $offer = $this->offer('Portal', 500, keys: 2);
        $soldOut = $this->createOffer($offer->product, 500, key: ['sold_at' => now()]);
        $switchedOff = $this->createOffer($offer->product, 500, offer: ['is_active' => false]);
        $orders = Order::count();

        foreach ([[$offer->id => 3], [$soldOut->id => 1], [$switchedOff->id => 1], [PHP_INT_MAX => 1], [$offer->id => 1, $soldOut->id => 1]] as $cart) {
            $this->app['cache']->flush(); // more than 5 orders in a minute
            $this->place($cart, 500)->assertConflict()->assertJson(['reason' => 'stock', 'order_id' => null]);
        }

        $this->assertSame($orders, Order::count());
        $this->assertSame(2, $offer->keys()->available()->count());
    }

    public function test_the_limit_of_five_counts_other_unpaid_orders_but_not_paid_or_expired_ones(): void
    {
        $offer = $this->offer('Portal', 500, keys: 20);
        $first = $this->place([$offer->id => 3], 1500);

        $this->place([$offer->id => 3], 1500)->assertConflict()->assertJson(['reason' => 'limit', 'order_id' => $first->json('data.id')]);
        $this->pay($first)->assertJsonPath('data.status', 'paid');
        $this->place([$offer->id => 5], 2500)->assertCreated();

        $this->travel(16)->minutes();
        $this->place([$offer->id => 5], 2500)->assertCreated();
    }

    public function test_when_your_own_unpaid_order_holds_the_last_key_the_answer_names_it(): void
    {
        $offer = $this->offer('Portal', 500, keys: 1);
        $order = $this->place([$offer->id => 1], 500)->json('data.id');

        $this->place([$offer->id => 1], 500)->assertConflict()->assertJson(['reason' => 'stock', 'order_id' => $order]);

        $this->actingAs(User::factory()->create());
        $this->place([$offer->id => 1], 500)->assertConflict()->assertJson(['reason' => 'stock', 'order_id' => null]);
    }

    #[DataProvider('wrongOrders')]
    public function test_an_edited_order_is_rejected(array $change): void
    {
        $offer = $this->offer('Portal', 500);
        $right = ['items' => [['offer_id' => $offer->id, 'quantity' => 1]], 'shown_total_cents' => 500, 'checkout_token' => (string) Str::uuid()];

        $this->postJson('/api/orders', [...$right, ...$change])->assertUnprocessable();
        $this->assertSame(0, Order::count());
    }

    public static function wrongOrders(): array
    {
        return [
            'empty cart' => [['items' => []]],
            'no cart' => [['items' => null]],
            'quantity six' => [['items' => [['offer_id' => 1, 'quantity' => 6]]]],
            'token is not a UUID' => [['checkout_token' => 'abc']],
            'no token' => [['checkout_token' => null]],
            'total is text' => [['shown_total_cents' => 'free']],
        ];
    }

    public function test_an_order_with_too_many_lines_is_rejected_without_checking_the_lines(): void
    {
        $this->postJson('/api/orders', [
            'checkout_token' => (string) Str::uuid(),
            'shown_total_cents' => 500,
            'items' => array_fill(0, 11, ['offer_id' => 'x', 'quantity' => 0]),
        ])->assertUnprocessable()->assertOnlyJsonValidationErrors('items');
    }

    public function test_the_sixth_order_in_a_minute_is_blocked(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->place([1 => 1], 500)->assertConflict();
        }

        $this->place([1 => 1], 500)->assertTooManyRequests();
    }

    // Paying and cancelling

    public function test_an_approved_payment_sells_exactly_these_keys(): void
    {
        $portal = $this->offer('Portal', 500, keys: 3);
        $doom = $this->offer('Doom', 700, keys: 1);
        $order = $this->place([$doom->id => 1, $portal->id => 2], 1700);

        $this->pay($order)->assertOk()->assertJsonPath('data.status', 'paid');

        $this->assertSame([2, 1], [$portal->keys()->whereNotNull('sold_at')->count(), $doom->keys()->whereNotNull('sold_at')->count()]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->json('data.id'), 'status' => 'approved', 'amount_cents' => 1700, 'method' => 'demo_card']);

        $keys = $this->show($order)->json('data.items.*.keys');
        $this->assertSame([2, 1], array_map(count(...), $keys));
        $this->assertCount(3, array_unique(array_merge(...$keys)));
        $this->travel(1)->days();
        $this->assertSame($keys, $this->show($order)->assertJsonPath('data.status', 'paid')->json('data.items.*.keys'));
    }

    #[TestWith([['price_cents' => 900]])]
    #[TestWith([['is_active' => false]])]
    public function test_a_later_change_of_the_offer_does_not_stop_the_payment_or_change_its_amount(array $change): void
    {
        $offer = $this->offer('Portal', 500, keys: 2);
        $order = $this->place([$offer->id => 2], 1000);
        $offer->update($change);

        $this->pay($order)->assertOk()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.total_cents', 1000);

        $this->assertDatabaseHas('payments', ['order_id' => $order->json('data.id'), 'status' => 'approved', 'amount_cents' => 1000]);
        $this->assertCount(2, $this->show($order)->json('data.items.0.keys'));
    }

    public function test_paying_twice_charges_once(): void
    {
        $order = $this->place([$this->offer('Portal', 500)->id => 1], 500);

        $this->pay($order)->assertJsonPath('data.status', 'paid');
        $this->pay($order, 'demo_declined_card')->assertOk()->assertJsonPath('data.status', 'paid');
        $this->cancel($order)->assertOk()->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseCount('payments', 1);
    }

    #[TestWith(['declined'])]
    #[TestWith(['cancelled'])]
    #[TestWith(['expired'])]
    public function test_try_again_after(string $end): void
    {
        $offer = $this->offer('Portal', 500, keys: 1);
        $token = (string) Str::uuid();
        $order = $this->place([$offer->id => 1], 500, $token);

        $status = match ($end) {
            'declined' => $this->pay($order, 'demo_declined_card')->json('data.status'),
            'cancelled' => $this->cancel($order)->json('data.status'),
            'expired' => $this->travel(15)->minutes() ?? $this->show($order)->json('data.status'),
        };

        $this->assertSame($end === 'declined' ? 'failed' : $end, $status);
        $this->assertSame(1, $offer->keys()->available()->count()); // the key is free at once
        $this->assertDatabaseCount('payments', $end === 'declined' ? 1 : 0);
        $this->pay($order)->assertOk()->assertJsonPath('data.status', $status); // it cannot be paid any more
        $this->assertSame(1, $offer->keys()->available()->count());

        // The old token returns the old order. A new one makes a new order with the same key.
        $this->place([$offer->id => 1], 500, $token)->assertOk()->assertJsonPath('data.status', $status);
        $new = $this->place([$offer->id => 1], 500)->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->cancel($order)->assertJsonPath('data.status', $status); // ending the old order again frees nothing
        $this->assertSame(0, $offer->keys()->available()->count());
        $this->pay($new)->assertJsonPath('data.status', 'paid');
        $this->assertSame([], $this->show($order)->json('data.items.0.keys'));
    }

    public function test_an_order_can_be_paid_until_its_last_second(): void
    {
        $this->freezeSecond();
        $order = $this->place([$this->offer('Portal', 500)->id => 1], 500);
        $this->travel(899)->seconds();

        $this->pay($order)->assertJsonPath('data.status', 'paid');
    }

    #[TestWith(['a key is missing'])]
    #[TestWith(['one key too many'])]
    #[TestWith(['a key of another offer'])]
    public function test_an_order_with_the_wrong_keys_is_never_paid(string $problem): void
    {
        $portal = $this->offer('Portal', 500, keys: 3);
        $doom = $this->offer('Doom', 100, keys: 1);
        $order = $this->place([$portal->id => 2], 1000);
        $held = $portal->keys()->whereNotNull('order_item_id')->first();
        $values = ['order_item_id' => $held->order_item_id, 'reserved_until' => $held->reserved_until];

        match ($problem) {
            'a key is missing' => $held->update(['order_item_id' => null, 'reserved_until' => null]),
            'one key too many' => $portal->keys()->available()->first()->update($values),
            'a key of another offer' => [$held->update(['order_item_id' => null, 'reserved_until' => null]), $doom->keys()->first()->update($values)],
        };
        $this->mock(PaymentProvider::class)->shouldNotReceive('charge');

        $this->pay($order)->assertServerError();

        $this->assertSame('pending', $this->show($order)->json('data.status'));
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(0, ProductKey::whereNotNull('sold_at')->count());
    }

    public function test_when_the_payment_provider_breaks_nothing_changes_and_the_buyer_can_pay_again(): void
    {
        $order = $this->place([$this->offer('Portal', 500)->id => 1], 500);
        $this->mock(PaymentProvider::class)->shouldReceive('charge')->once()->andThrow(new RuntimeException('No answer'));

        $this->pay($order)->assertServerError();
        $this->assertDatabaseCount('payments', 0);

        $this->app->forgetInstance(PaymentProvider::class);
        $this->pay($order)->assertJsonPath('data.status', 'paid');
    }

    #[TestWith([null])]
    #[TestWith(['cash'])]
    public function test_an_unknown_payment_method_is_rejected(mixed $method): void
    {
        $order = $this->place([$this->offer('Portal', 500)->id => 1], 500);

        $this->postJson("/api/orders/{$order->json('data.id')}/pay", ['method' => $method])->assertUnprocessable();
    }

    // Who sees what

    public function test_guests_get_401_and_other_users_get_404(): void
    {
        $offer = $this->offer('Portal', 500, keys: 2);
        $token = (string) Str::uuid();
        $order = $this->place([$offer->id => 1], 500, $token);
        $id = $order->json('data.id');
        $requests = [['GET', "/{$id}"], ['POST', "/{$id}/pay"], ['POST', "/{$id}/cancel"], ['GET', "/by-token/{$token}"]];

        $this->actingAs(User::factory()->create());
        foreach ($requests as [$verb, $path]) {
            $this->json($verb, "/api/orders{$path}", ['method' => 'demo_card'])->assertNotFound();
        }
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/orders/not-a-uuid')->assertNotFound();
        $this->getJson('/api/orders/'.Str::uuid())->assertNotFound();

        $this->app['auth']->forgetGuards();
        foreach ([...$requests, ['GET', ''], ['POST', '']] as [$verb, $path]) {
            $this->json($verb, "/api/orders{$path}")->assertUnauthorized();
        }
        $this->get("/api/orders/{$id}")->assertUnauthorized(); // opened directly in the browser
        $this->assertSame('pending', Order::sole()->status->value);
    }

    public function test_keys_are_only_in_the_paid_order_of_its_owner(): void
    {
        $offer = $this->offer('Portal', 500, keys: 1);
        $order = $this->place([$offer->id => 1], 500);
        $token = $order->json('data.checkout_token');

        $withoutKeys = [$order, $this->show($order), $this->pay($order), $this->pay($order), $this->cancel($order),
            $this->getJson('/api/orders'), $this->getJson("/api/orders/by-token/{$token}"), $this->place([$offer->id => 1], 500, $token)];

        foreach ($withoutKeys as $answer) {
            $answer->assertSuccessful();
            $this->assertStringNotContainsString('DEMO-', $answer->getContent());
        }

        $this->show($order)->assertJsonPath('data.items.0.keys', [$offer->keys()->sole()->code]);
        $this->assertStringNotContainsString('DEMO-', DB::table('product_keys')->value('code'));
    }

    public function test_no_order_answer_may_be_stored_by_the_browser(): void
    {
        $offer = $this->offer('Portal', 500, keys: 2);
        $token = (string) Str::uuid();
        $order = $this->place([$offer->id => 1], 500, $token);

        $answers = [
            [201, $order],
            [200, $this->getJson('/api/orders')],
            [200, $this->getJson("/api/orders/by-token/{$token}")],
            [200, $this->show($order)],
            [200, $this->pay($order)],
            [200, $this->show($order)], // now with the key
            [200, $this->cancel($order)],
            [404, $this->getJson('/api/orders/'.Str::uuid())],
            [409, $this->place([$offer->id => 1], 1)],
            [422, $this->postJson('/api/orders')],
        ];
        $this->app['auth']->forgetGuards();
        $answers[] = [401, $this->getJson('/api/orders')];

        foreach ($answers as [$status, $answer]) {
            $answer->assertStatus($status);
            $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'), "The answer with status {$status}");
        }
    }

    public function test_an_error_shows_no_key_in_the_answer_or_the_log(): void
    {
        config(['app.debug' => true]); // the most talkative setting
        $log = '';
        Event::listen(function (MessageLogged $event) use (&$log) {
            $log .= $event->message.print_r(array_map(strval(...), $event->context), true);
        });

        $offer = $this->offer('Portal', 500, keys: 2);
        $order = $this->place([$offer->id => 2], 1000);
        $this->mock(PaymentProvider::class)->shouldReceive('charge')->once()->andThrow(new RuntimeException('No answer'));
        $pay = $this->pay($order)->assertServerError();

        $this->app->forgetInstance(PaymentProvider::class);
        $this->pay($order)->assertOk();
        // The first key can be read and the second cannot, so the error comes while a readable key is in memory.
        DB::table('product_keys')->where('id', $offer->keys()->max('id'))->update(['code' => 'broken']);
        $show = $this->show($order)->assertServerError();

        $this->assertStringContainsString('No answer', $log);
        $this->assertStringContainsString('DecryptException', $log);
        $this->assertStringNotContainsString('DEMO-', $log.$pay->getContent().$show->getContent());
    }

    public function test_the_history_shows_the_newest_first_ten_at_a_time_with_the_same_number_of_queries(): void
    {
        $offers = array_map(fn (string $title) => $this->offer($title, 500, keys: 5), ['One', 'Two']);
        $this->place([$offers[0]->id => 1], 500);
        $few = $this->countQueries();

        for ($i = 0; $i < 11; $i++) {
            $this->travel(16)->minutes();
            $last = $this->place([$offers[0]->id => 1, $offers[1]->id => 1], 1000)->json('data.id');
        }

        $this->assertSame($few, $this->countQueries());
        $this->getJson('/api/orders')->assertJsonCount(10, 'data')->assertJsonPath('data.0.id', $last)
            ->assertJsonPath('data.0.status', 'pending')->assertJsonPath('data.1.status', 'expired')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/orders?page=2')->assertJsonCount(2, 'data');
    }

    #[TestWith(['9223372036854775807'])]
    #[TestWith(['10001'])]
    #[TestWith(['0'])]
    public function test_the_history_refuses_an_impossible_page(string $page): void
    {
        $this->place([$this->offer('Portal', 500)->id => 1], 500)->assertCreated();

        $this->getJson("/api/orders?page={$page}")->assertUnprocessable()->assertOnlyJsonValidationErrors('page');
    }

    private function countQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/orders')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /** An offer with this many keys. */
    private function offer(string $title, int $price, int $keys = 1): Offer
    {
        $offer = $this->createOffer($this->createProduct($title, null), $price, key: ['code' => 'DEMO-'.Str::random(8)]);

        for ($i = 1; $i < $keys; $i++) {
            $this->createKey($offer);
        }

        return $offer;
    }

    /** @param  array<int, int>  $cart  quantity by offer id */
    private function place(array $cart, int $total, ?string $token = null): TestResponse
    {
        return $this->postJson('/api/orders', [
            'checkout_token' => $token ?? (string) Str::uuid(),
            'shown_total_cents' => $total,
            'items' => array_map(fn (int $id, int $quantity) => ['offer_id' => $id, 'quantity' => $quantity], array_keys($cart), $cart),
        ]);
    }

    private function show(TestResponse $order): TestResponse
    {
        return $this->getJson('/api/orders/'.$order->json('data.id'));
    }

    private function pay(TestResponse $order, string $method = 'demo_card'): TestResponse
    {
        return $this->postJson("/api/orders/{$order->json('data.id')}/pay", ['method' => $method]);
    }

    private function cancel(TestResponse $order): TestResponse
    {
        return $this->postJson("/api/orders/{$order->json('data.id')}/cancel");
    }
}
