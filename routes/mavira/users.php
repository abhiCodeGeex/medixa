<?php

use App\Http\Controllers\Mavira\UserController;
use Illuminate\Support\Facades\Route;

// Mavira Health users routes - see routes/mavira.php. An owner's users (Family / Carer / Doctor, Edit
// Profile, assigned patients): create (email invite), edit, remove, resend / cancel the invite.
Route::middleware('auth')->prefix('care/users')->name('mavira.users.')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/create', [UserController::class, 'create'])->name('create');
    Route::get('/patient-options', [UserController::class, 'patientOptions'])->middleware('throttle:120,1')->name('patient-options');
    Route::post('/', [UserController::class, 'store'])->middleware('throttle:30,1')->name('store');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('edit');
    Route::put('/{user}', [UserController::class, 'update'])->whereNumber('user')->name('update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('destroy');
    Route::post('/{user}/resend', [UserController::class, 'resend'])->whereNumber('user')->middleware('throttle:10,1')->name('resend');
});

// The former Team and Access pages became the Users page.
Route::middleware('auth')->group(function (): void {
    Route::permanentRedirect('/care/team', '/care/users');
    Route::permanentRedirect('/care/access', '/care/users');
});
