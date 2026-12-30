<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\NeverStore;
use Illuminate\Support\Facades\Route;

// No throttle here: rate limiting uses the cache, and this check must not depend on it.
Route::get('/health', [HealthController::class, 'app']);

// At most 30 requests per minute per IP address.
Route::get('/health/db', [HealthController::class, 'database'])->middleware('throttle:30,1');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/products/{slug}/offers', [ProductController::class, 'offers']);
Route::get('/products/{slug}/versions', [ProductController::class, 'versions']);
Route::get('/filters', [ProductController::class, 'filters']);
Route::get('/search/suggest', [ProductController::class, 'suggest'])->middleware('throttle:suggest');

Route::get('/home/blocks', [HomeController::class, 'index']);
Route::get('/home/blocks/{type}', [HomeController::class, 'show']);

// Needs no session: a guest and a signed-in user get the same answer.
Route::post('/cart/quote', [CartController::class, 'quote'])->middleware('throttle:cart');

// "web" gives these routes the session cookie and rejects forged POST requests (CSRF).
// The other routes do without it, so /health and the store never start a session.
Route::middleware('web')->prefix('auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('/demo', [AuthController::class, 'demo'])->middleware('throttle:demo');
    Route::post('/logout', [AuthController::class, 'logout']);
});

// "auth" answers 401 to guests. whereUuid answers 404 to an id that is not a UUID.
// NeverStore runs first (see bootstrap/app.php), so it also covers the errors of everything after it.
Route::middleware([NeverStore::class, 'web', 'auth'])->prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::post('/', [OrderController::class, 'store'])->middleware('throttle:place-order');
    Route::get('/by-token/{token}', [OrderController::class, 'byToken'])->whereUuid('token');
    Route::get('/{id}', [OrderController::class, 'show'])->whereUuid('id');
    Route::post('/{id}/pay', [OrderController::class, 'pay'])->whereUuid('id')->middleware('throttle:end-order');
    Route::post('/{id}/cancel', [OrderController::class, 'cancel'])->whereUuid('id')->middleware('throttle:end-order');
});
