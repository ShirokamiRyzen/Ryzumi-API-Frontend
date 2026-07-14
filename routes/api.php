<?php

use App\Http\Controllers\Api\ProxyController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/stats', [StatsController::class, 'index']);
Route::post('/stats/increment', [StatsController::class, 'increment']);
Route::post('/stats/update', [StatsController::class, 'update']);
Route::post('/stats/reset-daily', [StatsController::class, 'resetDaily']);

Route::post('/pg/callback/mustika', [App\Http\Controllers\Api\PaymentController::class, 'handleCallback']);

// Catch-all route to proxy requests dynamically to the active backend node
Route::any('{any}', [ProxyController::class, 'proxy'])->where('any', '.*');
