<?php

namespace Tests\Feature;

use App\Models\Offer;
use App\Models\Order;
use App\Models\ProductKey;
use App\Models\User;
use App\Services\Checkout\OrderPlacer;
use Closure;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\CreatesProducts;
use Tests\TestCase;

/**
 * Requests at the same moment. Each buyer is a separate PHP process with its own database connection.
 *
 * The test itself holds the lock on an offer, starts the buyers, waits until Postgres says that all of them
 * are waiting, and then lets go. So the buyers always meet, and the result does not depend on luck.
 */
class CheckoutRaceTest extends TestCase
{
    // Not RefreshDatabase: that keeps everything in one open transaction, which other connections cannot see.
    use CreatesProducts, DatabaseTruncation;

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections(); // the other tests expect empty tables

        parent::tearDown();
    }

    public function test_two_buyers_want_the_last_key(): void
    {
        $offer = $this->offer(keys: 1);

        $answers = $this->race($offer, [$this->placing([$offer]), $this->placing([$offer])]);

        $this->assertResults(['409 stock', 'pending'], $answers);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, ProductKey::whereNotNull('reserved_until')->count());
    }

    public function test_a_double_click_on_place_order(): void
    {
        $offer = $this->offer(keys: 5);
        $click = $this->placing([$offer]);

        $answers = $this->race($offer, [$click, $click]);

        $this->assertResults(['pending', 'pending'], $answers);
        $this->assertSame($answers[0]['order'], $answers[1]['order']);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, ProductKey::whereNotNull('reserved_until')->count());
    }

    /** The carts have no common offer, so the locks do not help. Only the unique rule stops the second order. */
    public function test_one_token_for_two_different_carts(): void
    {
        [$one, $two] = [$this->offer(keys: 5), $this->offer(keys: 5)];
        $first = $this->placing([$one]);
        $second = [...$this->placing([$two]), 'user' => $first['user'], 'token' => $first['token']];

        // Place the first order here, but do not commit it yet: the second must wait at the unique rule.
        DB::beginTransaction();
        $order = app(OrderPlacer::class)->place(User::find($first['user']), $first['token'], $first['items'], 500);
        $process = $this->start($second);
        $this->waitUntilBlocked(1);
        DB::commit();
        $answer = $this->answer($process);

        $this->assertSame('409 token', $answer['result']);
        $this->assertSame(1, $answer['rollbacks']); // it did reach the unique rule
        $this->assertSame([$order->id], Order::pluck('id')->all());
        $this->assertSame(0, $two->keys()->whereNotNull('reserved_until')->count());
    }

    public function test_carts_with_the_same_offers_in_opposite_order_do_not_deadlock(): void
    {
        [$one, $two] = [$this->offer(keys: 5), $this->offer(keys: 5)];

        $answers = $this->race($one, [$this->placing([$one, $two]), $this->placing([$two, $one])]);

        $this->assertResults(['pending', 'pending'], $answers);
        $this->assertSame([0, 0], array_column($answers, 'rollbacks')); // a deadlock that was tried again would count here
    }

    public function test_a_double_click_on_pay(): void
    {
        $offer = $this->offer(keys: 2);
        $order = $this->order($offer);

        $answers = $this->race($offer, [['do' => 'pay', 'order' => $order->id], ['do' => 'pay', 'order' => $order->id]]);

        $this->assertResults(['paid', 'paid'], $answers);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(1, ProductKey::whereNotNull('sold_at')->count());
    }

    public function test_pay_and_cancel_at_the_same_time(): void
    {
        $offer = $this->offer(keys: 1);
        $order = $this->order($offer);

        $answers = $this->race($offer, [['do' => 'pay', 'order' => $order->id], ['do' => 'cancel', 'order' => $order->id]]);

        // Either may win, but both must report the same end, and the key and the payment must match it.
        $paid = $order->fresh()->status->value === 'paid';
        $this->assertResults($paid ? ['paid', 'paid'] : ['cancelled', 'cancelled'], $answers);
        $this->assertDatabaseCount('payments', $paid ? 1 : 0);
        $this->assertSame($paid ? 0 : 1, ProductKey::available()->count());
    }

    /**
     * Pay starts in time, then waits for the lock until the reservation is over. A clock that was read before
     * the wait, such as now() in Postgres, would say that there is still time.
     */
    #[TestWith([false])]
    #[TestWith([true])]
    public function test_the_reservation_expires_while_pay_waits(bool $someoneTakesTheKey): void
    {
        $offer = $this->offer(keys: 1);
        $order = $this->order($offer);
        $expiresAt = now()->addSeconds(8)->startOfSecond();
        $order->update(['expires_at' => $expiresAt]);
        ProductKey::query()->update(['reserved_until' => $expiresAt]);

        $answers = $this->race($offer, [['do' => 'pay', 'order' => $order->id]], function () use ($expiresAt, $someoneTakesTheKey, $offer) {
            $this->assertTrue(now()->isBefore($expiresAt), 'Pay must have started before the order expired.');
            usleep(1000 * (int) ceil(now()->diffInMilliseconds($expiresAt)) + 200_000);

            if ($someoneTakesTheKey) {
                $this->order($offer);
            }
        });

        $this->assertResults(['expired'], $answers);
        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(0, ProductKey::whereNotNull('sold_at')->count());
        $this->assertSame($someoneTakesTheKey ? 0 : 1, ProductKey::available()->count());
    }

    /** Holds the offer, starts the tasks, waits until all of them are blocked, and lets go. */
    private function race(Offer $offer, array $tasks, ?Closure $whileTheyWait = null): array
    {
        DB::beginTransaction();
        Offer::whereKey($offer->id)->lockForUpdate()->sole();
        $processes = array_map($this->start(...), $tasks);
        $this->waitUntilBlocked(count($tasks));
        $whileTheyWait?->__invoke();
        DB::commit();

        return array_map($this->answer(...), $processes);
    }

    private function start(array $task): InvokedProcess
    {
        return Process::path(base_path())->timeout(40)->start([PHP_BINARY, 'tests/Race/buyer.php', json_encode($task)]);
    }

    private function answer(InvokedProcess $process): array
    {
        $result = $process->wait();
        $answer = json_decode($result->output(), true);
        $this->assertIsArray($answer, $result->output().$result->errorOutput());

        return $answer;
    }

    /** Asks Postgres how many other connections to this database are waiting for a lock. */
    private function waitUntilBlocked(int $count): void
    {
        for ($i = 0; $i < 200; $i++) {
            DB::select('select pg_stat_clear_snapshot()'); // or we would get the same answer until the transaction ends
            $blocked = DB::scalar("select count(*) from pg_stat_activity where datname = current_database() and wait_event_type = 'Lock'");

            if ($blocked === $count) {
                return;
            }

            usleep(50_000);
        }

        $this->fail("Expected {$count} waiting connections, but there are {$blocked}.");
    }

    /** What a new buyer sends for one key of each offer. */
    private function placing(array $offers): array
    {
        return [
            'do' => 'place',
            'user' => User::factory()->create()->id,
            'token' => (string) Str::uuid(),
            'items' => array_map(fn (Offer $offer) => ['offer_id' => $offer->id, 'quantity' => 1], $offers),
            'total' => 500 * count($offers),
        ];
    }

    private function order(Offer $offer): Order
    {
        $task = $this->placing([$offer]);

        return app(OrderPlacer::class)->place(User::find($task['user']), $task['token'], $task['items'], $task['total']);
    }

    private function offer(int $keys): Offer
    {
        $offer = $this->createOffer($this->createProduct('Game '.Str::random(6), null), 500);

        for ($i = 1; $i < $keys; $i++) {
            $this->createKey($offer);
        }

        return $offer;
    }

    /** Compares without looking at who came first. */
    private function assertResults(array $expected, array $answers): void
    {
        $this->assertEqualsCanonicalizing($expected, array_column($answers, 'result'));
    }
}
