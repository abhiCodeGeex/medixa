<?php

use App\Http\Controllers\RedirectController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Declared last so /admin, /up and every other route are matched first.
Route::get('/{code}', RedirectController::class)
    ->where('code', '[A-Za-z0-9]{4,16}')
    ->name('short-url.redirect');
