<?php

return [
    'enabled' => (bool) env('TURNSTILE_ENABLED', false),
    'site_key' => (string) env('TURNSTILE_SITE_KEY', ''),
    'secret_key' => (string) env('TURNSTILE_SECRET_KEY', ''),
    'mode' => (string) env('TURNSTILE_MODE', 'managed'),
    'verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
];
