<?php

use App\Http\Controllers\Api\ActorController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CinemaController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\GenreController;
use App\Http\Controllers\Api\HallController;
use App\Http\Controllers\Api\MovieController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PromoCodeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ScreeningController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
| Access (admin > manager > client, a higher role has all rights of the lower ones):
|   cinemas, halls, genres, actors, movies, screenings — read: client; create/update: manager; delete: admin
|   customers, promo-codes                              — read/create/update: manager; delete: admin
|   orders, tickets, payments — client: own records only (list, view, buy, pay, cancel);
|                               create for any customer / update: manager; delete: admin
|   reviews                   — client: approved + own, writes own; manager: moderation; delete: owner or admin
|   reports                   — manager
|   users                     — admin only
*/

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);

    $catalog = [
        'cinemas' => CinemaController::class,
        'halls' => HallController::class,
        'genres' => GenreController::class,
        'actors' => ActorController::class,
        'movies' => MovieController::class,
        'screenings' => ScreeningController::class,
    ];
    foreach ($catalog as $name => $controller) {
        Route::apiResource($name, $controller)->only(['index', 'show']);
        Route::apiResource($name, $controller)->only(['store', 'update'])->middleware('role:manager');
        Route::apiResource($name, $controller)->only(['destroy'])->middleware('role:admin');
    }
    Route::get('screenings/{screening}/seats', [ScreeningController::class, 'seats']);

    foreach (['customers' => CustomerController::class, 'promo-codes' => PromoCodeController::class] as $name => $controller) {
        Route::apiResource($name, $controller)->except(['destroy'])->middleware('role:manager');
        Route::apiResource($name, $controller)->only(['destroy'])->middleware('role:admin');
    }

    // Ownership for clients is checked inside the controllers
    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store']);
    Route::post('orders/{order}/pay', [OrderController::class, 'pay']);
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::apiResource('orders', OrderController::class)->only(['update'])->middleware('role:manager');
    Route::apiResource('orders', OrderController::class)->only(['destroy'])->middleware('role:admin');

    Route::apiResource('tickets', TicketController::class)->only(['index', 'show', 'store']);
    Route::apiResource('tickets', TicketController::class)->only(['update'])->middleware('role:manager');
    Route::apiResource('tickets', TicketController::class)->only(['destroy'])->middleware('role:admin');

    Route::apiResource('payments', PaymentController::class)->only(['index', 'show']);
    Route::apiResource('payments', PaymentController::class)->only(['store', 'update'])->middleware('role:manager');
    Route::apiResource('payments', PaymentController::class)->only(['destroy'])->middleware('role:admin');

    Route::apiResource('reviews', ReviewController::class);

    Route::get('reports/sales', [ReportController::class, 'sales'])->middleware('role:manager');

    Route::apiResource('users', UserController::class)->middleware('role:admin');
});
