<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GadgetController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PriceAlertController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'data' => $request->user(),
        ]);
    });

    Route::get('/gadgets/{id}/price-histories', [GadgetController::class, 'priceHistories']);
    Route::get('/gadgets/{id}/price-alerts', [PriceAlertController::class, 'index']);
    Route::post('/gadgets/{id}/price-alerts', [PriceAlertController::class, 'store']);
    Route::delete('/gadgets/{id}/price-alerts/{alertId}', [PriceAlertController::class, 'destroy']);
    Route::apiResource('gadgets', GadgetController::class);
});
