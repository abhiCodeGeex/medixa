<?php

use App\Http\Controllers\Api\ShortUrlController;
use App\Http\Middleware\AuthenticateClient;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([AuthenticateClient::class, 'throttle:120,1'])->group(function (): void {
    Route::post('/short-urls', [ShortUrlController::class, 'store']);
    Route::get('/short-urls/{code}', [ShortUrlController::class, 'show']);
});
