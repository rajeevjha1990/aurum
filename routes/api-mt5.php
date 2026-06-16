<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MT5Controller;

/*
| MT5 EA API Routes
| aurumtrade.io/api/mt5/*
*/

Route::prefix('api/mt5')->group(function () {
    // EA sends data
    Route::post('/tick', [MT5Controller::class, 'receiveTick'])->name('mt5.tick');
    Route::post('/heartbeat', [MT5Controller::class, 'heartbeat'])->name('mt5.heartbeat');
    Route::post('/account-info', [MT5Controller::class, 'accountInfo'])->name('mt5.account');
    Route::post('/order-result', [MT5Controller::class, 'orderResult'])->name('mt5.order.result');
    
    // Phase 7: Position tracking
    Route::post('/positions/update', [MT5Controller::class, 'positionsUpdate'])->name('mt5.positions.update');
    Route::post('/position/closed', [MT5Controller::class, 'positionClosed'])->name('mt5.position.closed');
    
    // EA polls
    Route::get('/orders/pending', [MT5Controller::class, 'getPendingOrders'])->name('mt5.orders.pending');
    
    // Admin status
    Route::get('/status', [MT5Controller::class, 'status'])->name('mt5.status');
});

// User Manual Trading API (Phase 17)
Route::prefix('mt5')->group(function () {
    Route::get('/orders/pending', [\App\Http\Controllers\Api\UserOrderApiController::class, 'pending']);
    Route::post('/orders/{orderId}/confirm', [\App\Http\Controllers\Api\UserOrderApiController::class, 'confirm']);
    Route::post('/orders/{orderId}/fail', [\App\Http\Controllers\Api\UserOrderApiController::class, 'fail']);
    Route::post('/positions/closed', [\App\Http\Controllers\Api\UserOrderApiController::class, 'positionClosed']);
});
