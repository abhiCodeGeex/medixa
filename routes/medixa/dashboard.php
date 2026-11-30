<?php

use Illuminate\Support\Facades\Route;

// Medixa dashboard routes - see routes/medixa.php.

// PLACEHOLDER (foundation) - the dashboard agent replaces this with DashboardController.
Route::middleware('auth')->get('/care', fn () => view('medixa.layouts.app'))->name('medixa.dashboard');
