<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    // Only the API is called cross-origin; no Sanctum (auth uses Supabase tokens).
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // X-12: only our own client may call the API from a browser. Comma-separate to allow
    // more than one (e.g. a staging client): CLIENT_URL=https://a.example,https://b.example
    'allowed_origins' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('CLIENT_URL', 'http://localhost:3000'))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // Readable by the client: the id to quote when reporting a problem (#5) and how long
    // to wait after a 429.
    'exposed_headers' => ['X-Request-Id', 'Retry-After'],

    // Browsers may cache the preflight answer for an hour instead of asking every time.
    'max_age' => 3600,

    'supports_credentials' => false,

];
