<?php

declare(strict_types=1);

use App\Modules\Orders\Http\Controllers\OrderController;
use App\Modules\Orders\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('orders/quote', [OrderController::class, 'quote'])->name('orders.quote');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});

// Suivi public par QR code : sans connexion, limité en fréquence.
Route::get('track/{token}', [TrackingController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('orders.track');
