<?php

return [
    /*
    | The React frontend lives on another origin and calls /api/* with fetch().
    | Set CORS_ALLOWED_ORIGINS to a comma-separated list (e.g.
    | "https://maxlifecenter.org,http://localhost:5173"). "*" is fine for a
    | read-only public API but the explicit list is safer in production.
    */
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', env('CORS_ALLOWED_ORIGINS', '*'))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
