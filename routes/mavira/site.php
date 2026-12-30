<?php

use App\Http\Controllers\Mavira\SiteController;
use Illuminate\Support\Facades\Route;

// Mavira Health marketing pages (public) - see routes/mavira.php. Names: mavira.site.*.
// New URIs only: ScanLink's /contact, /privacy and /terms stay as they are.
Route::controller(SiteController::class)->name('mavira.site.')->group(function (): void {
    Route::get('/how-it-works', 'howItWorks')->name('how-it-works');
    Route::get('/ndis-providers', 'ndisProviders')->name('ndis-providers');
    Route::get('/id-and-wristband', 'idWristband')->name('id-wristband');
    // Old address (the ID type "bracelet" was renamed to wristband): keep links working.
    Route::permanentRedirect('/id-and-bracelet', '/id-and-wristband');
    Route::get('/plans', 'pricing')->name('pricing'); // /pricing is ScanLink's
    Route::get('/about-us', 'about')->name('about');
    Route::get('/example-profile', 'example')->name('example');
    Route::get('/security', 'security')->name('security');
    Route::get('/resources', 'resources')->name('resources');
    Route::get('/privacy-policy', 'privacy')->name('privacy');
    Route::get('/terms-of-use', 'terms')->name('terms');
    Route::get('/contact-us', 'contact')->name('contact');
    Route::post('/contact-us', 'submitContact')->middleware('throttle:5,1')->name('contact.submit');
});
