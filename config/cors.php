<?php

/*
 | B2B has no public API, so no path answers requests from other websites.
 | Without this file Laravel would allow every origin on api/*.
 */
return [
    'paths' => [],
    'allowed_methods' => ['GET', 'POST'],
    'allowed_origins' => [env('APP_URL', 'http://localhost')],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
