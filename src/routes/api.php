<?php

use App\Http\Controllers\Api\V1\CapacityController;
use App\Http\Controllers\Api\V1\CapacityRequestController;
use App\Http\Middleware\IdentifyCaller;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->middleware(IdentifyCaller::class)
    ->group(function (): void {
        Route::get('/capacity', [CapacityController::class, 'index']);

        Route::post('/capacity-requests/check', [CapacityRequestController::class, 'check']);
        Route::post('/capacity-requests', [CapacityRequestController::class, 'store']);
        Route::get('/capacity-requests', [CapacityRequestController::class, 'index']);
        Route::get('/capacity-requests/{id}', [CapacityRequestController::class, 'show']);
        Route::post('/capacity-requests/{id}/confirm', [CapacityRequestController::class, 'confirm']);
        Route::post('/capacity-requests/{id}/cancel', [CapacityRequestController::class, 'cancel']);
    });
