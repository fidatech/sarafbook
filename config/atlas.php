<?php

return [
    // Clients get <id>.<client_domain> by default, e.g. kochai.atlas.af
    'client_domain' => env('ATLAS_CLIENT_DOMAIN', 'atlas.af'),
    // free trial for companies that sign up on the website
    'trial_days' => (int) env('ATLAS_TRIAL_DAYS', 14),
    // Shown to clients whose subscription has ended.
    // what the website shows: one payment to start, then the server each year (US dollars)
    'price_first' => (int) env('ATLAS_PRICE_FIRST', 500),
    'price_yearly' => (int) env('ATLAS_PRICE_YEARLY', 100),

    'support_whatsapp' => env('ATLAS_SUPPORT_WHATSAPP', '12312934215'),

    // cPanel hosting: databases and client subdomains are asked from cPanel (UAPI). Empty user = not cPanel.
    'cpanel' => [
        'user' => env('CPANEL_USER'),
        'token' => env('CPANEL_TOKEN'),
        'url' => env('CPANEL_URL', 'https://127.0.0.1:2083'),
        'docroot' => env('CPANEL_DOCROOT', 'atlas/public'),   // folder of each client subdomain, from the home folder
        'wildcard' => (bool) env('CPANEL_WILDCARD', false),    // true when *.domain already points at Atlas
    ],
];
