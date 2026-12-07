<?php

return [
    'url' => rtrim((string) env('ANYAM_URL', 'http://localhost:8080/project-x/control-plane'), '/'),
    'auth_url' => rtrim((string) env('ANYAM_AUTH_URL', env('ANYAM_URL', 'http://localhost:8080/project-x/control-plane')), '/'),
    'internal_url' => rtrim((string) env('ANYAM_INTERNAL_URL', env('ANYAM_URL', 'http://localhost:8080/project-x/control-plane')), '/'),
    'app_slug' => env('ANYAM_APP_SLUG', 'anyam-app'),
    'environment' => env('ANYAM_ENV', env('APP_ENV', 'dev')),
    'client_id' => env('ANYAM_CLIENT_ID'),
    'client_secret' => env('ANYAM_CLIENT_SECRET'),
    'redirect_uri' => env('ANYAM_REDIRECT_URI'),
    'signing_secret' => env('ANYAM_SIGNING_SECRET'),
    'developer_token' => env('ANYAM_TOKEN'),
    'manifest_path' => base_path('platform.json'),
    'signature_tolerance_seconds' => 60,
];
