<?php

use App\Http\Controllers\FrontendController;
use Illuminate\Support\Facades\Route;

// Every address outside /api gets the React app, which then decides which page to show.
// The "web" middleware is off because it starts a session, and that would wake the database.
Route::get('/{path?}', FrontendController::class)
    ->where('path', '(?!api(/|$)).*')
    ->withoutMiddleware('web');
