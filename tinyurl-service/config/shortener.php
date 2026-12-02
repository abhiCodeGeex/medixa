<?php

return [
    /*
    | The address short links are served from, e.g. https://sl.gg. Defaults to APP_URL.
    */
    // An empty SHORT_URL_BASE= in .env counts as unset, so links fall back to APP_URL.
    'base_url' => env('SHORT_URL_BASE') ?: env('APP_URL', 'http://localhost'),

    /*
    | Code length. Codes use digits and A-Z without the look-alikes I, L, O and U.
    */
    'length' => (int) env('SHORT_URL_LENGTH', 7),
];
