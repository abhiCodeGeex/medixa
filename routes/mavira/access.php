<?php

use App\Http\Controllers\Mavira\InvitationController;
use Illuminate\Support\Facades\Route;

// Mavira Health invitation routes - see routes/mavira.php. Owner invitations (made in the admin panel)
// and user invitations (made by an owner on the Users page): the person sets a name and password.
Route::get('/care/invitations/{token}', [InvitationController::class, 'show'])->name('mavira.invitations.show');
Route::post('/care/invitations/{token}/accept', [InvitationController::class, 'accept'])->middleware('throttle:10,1')->name('mavira.invitations.accept');
