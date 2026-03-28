<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google OAuth & API Configuration
    |--------------------------------------------------------------------------
    */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),

        // OAuth scopes needed for SEO Platform
        'scopes' => [
            'https://www.googleapis.com/auth/webmasters.readonly',  // GSC read
            'https://www.googleapis.com/auth/webmasters',           // GSC write
            'https://www.googleapis.com/auth/analytics.readonly',   // GA4 read
            'https://www.googleapis.com/auth/indexing',             // Indexing API
            'https://www.googleapis.com/auth/business.manage',     // Google Business Profile
        ],

        // PageSpeed Insights API (no OAuth needed, just API key)
        'pagespeed_api_key' => env('GOOGLE_PAGESPEED_API_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Anthropic (Claude AI) Configuration
    |--------------------------------------------------------------------------
    */
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY') ?: (function () {
            $envFile = base_path('.env');
            if (file_exists($envFile)) {
                foreach (file($envFile) as $line) {
                    if (str_starts_with(trim($line), 'ANTHROPIC_API_KEY=')) {
                        return trim(str_replace(['ANTHROPIC_API_KEY=', '"', "'"], '', trim($line)));
                    }
                }
            }
            return '';
        })(),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
    ],

];
