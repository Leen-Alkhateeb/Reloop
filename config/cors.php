<?php

$origins = array_filter(array_map('trim', explode(',', (string) env('CHAT_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost')))));

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['POST', 'OPTIONS'],
    'allowed_origins' => $origins,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Content-Type', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
