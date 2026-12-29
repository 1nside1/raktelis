<?php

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
