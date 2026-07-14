<?php

use App\Http\Controllers\Api\ProxyController;
use Illuminate\Support\Facades\Route;

Route::post('/pg/callback/mustika', [App\Http\Controllers\Api\PaymentController::class, 'handleCallback']);

// Catch-all route to proxy requests dynamically to the active backend node
Route::any('{any}', [ProxyController::class, 'proxy'])->where('any', '.*');
