<?php

/**
 * One buyer in a PHP process of its own, with its own database connection. CheckoutRaceTest starts several.
 * Usage: php tests/Race/buyer.php '{"do":"place", ...}'. The answer is one line of JSON.
 */

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CheckoutConflict;
use App\Services\Checkout\OrderPayer;
use App\Services\Checkout\OrderPlacer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Event;
use Tests\TestDatabase;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
TestDatabase::check();

$task = json_decode($argv[1], true);
$rollbacks = 0;
Event::listen(TransactionRolledBack::class, function () use (&$rollbacks) {
    $rollbacks++;
});

try {
    $order = match ($task['do']) {
        'place' => app(OrderPlacer::class)->place(User::find($task['user']), $task['token'], $task['items'], $task['total']),
        'pay' => app(OrderPayer::class)->pay(Order::find($task['order']), PaymentMethod::Card),
        'cancel' => app(OrderPayer::class)->cancel(Order::find($task['order'])),
    };
    $answer = ['result' => $order->currentStatus()->value, 'order' => $order->id];
} catch (CheckoutConflict $conflict) {
    $answer = ['result' => "409 {$conflict->reason}", 'order' => null];
} catch (Throwable $error) {
    $answer = ['result' => $error::class.': '.$error->getMessage(), 'order' => null];
}

echo json_encode([...$answer, 'rollbacks' => $rollbacks]);
