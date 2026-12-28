<?php

/* Project settings. Secrets come from .env; business settings live in the site_settings table (Admin -> Site settings). */
return [
    'admin_seed_name' => env('ADMIN_SEED_NAME', 'Site Admin'),
    'admin_seed_email' => env('ADMIN_SEED_EMAIL'),
    'admin_seed_password' => env('ADMIN_SEED_PASSWORD'),
    'noindex' => (bool) env('SITE_NOINDEX', false),
    'tidy_titles' => (bool) env('NZ_TIDY_TITLES', false),
    'recaptcha' => ['site_key' => env('RECAPTCHA_SITE_KEY'), 'secret_key' => env('RECAPTCHA_SECRET_KEY')],
    'ghl' => ['token' => env('GHL_API_TOKEN'), 'location_id' => env('GHL_LOCATION_ID')],
];
