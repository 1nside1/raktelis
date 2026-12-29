<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// No throttle here: rate limiting uses the cache, and this check must not depend on it.
Route::get('/health', [HealthController::class, 'app']);

// At most 30 requests per minute per IP address.
Route::get('/health/db', [HealthController::class, 'database'])->middleware('throttle:30,1');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/products/{slug}/offers', [ProductController::class, 'offers']);
Route::get('/filters', [ProductController::class, 'filters']);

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
