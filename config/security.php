<?php

return [
    'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
    'hsts' => [
        'max_age'            => (int) env('HSTS_MAX_AGE', 31536000),
        'include_subdomains' => (bool) env('HSTS_INCLUDE_SUBDOMAINS', false),
        'preload'            => (bool) env('HSTS_PRELOAD', false),
    ],
    'csp' => [
        'default-src'     => ["'self'"],
        'script-src'      => ["'self'", "'unsafe-inline'", 'https://cdnjs.cloudflare.com', 'https://cdn.jsdelivr.net'],
        'style-src'       => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'],
        'font-src'        => ["'self'", 'https://fonts.gstatic.com'],
        'img-src'         => ["'self'", 'data:', 'blob:'],
        'connect-src'     => ["'self'"],
        'frame-src'       => ["'self'", 'https://www.google.com'],
        'object-src'      => ["'none'"],
        'base-uri'        => ["'self'"],
        'form-action'     => ["'self'"],
        'frame-ancestors' => ["'self'"],
    ],
    'csp_report_only' => (bool) env('CSP_REPORT_ONLY', false),
];