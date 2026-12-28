<?php

use Illuminate\Support\Facades\Route;

/*
| Mavira Health API (prefix /api). Versioned routes for the mobile app and watch app live in
| routes/api/mavira-v1.php (Sanctum token auth).
*/

require __DIR__.'/api/mavira-v1.php';

// Stripe webhook (no CSRF / session) - routes/api/stripe.php, owned by the orders feature.
require __DIR__.'/api/stripe.php';
