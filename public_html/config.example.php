<?php
// COUGAR Hostinger configuration.
// Replace the database values with the credentials from hPanel > Databases > Management.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'CHANGE_ME_DATABASE',
        'user' => 'CHANGE_ME_USER',
        'pass' => 'CHANGE_ME_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'site_url' => 'https://cougar.moustafasalama.com', // Set explicitly; do not derive payment redirects from Host headers
    'timezone' => 'Asia/Dubai',
    'security_secret' => '', // Optional random secret; if blank, a server-side derived secret is used
    'network' => [
        // N-Genius / Network International service account credentials.
        // Keep these server-side only. Never put them in JavaScript.
        'environment' => 'sandbox', // sandbox | production
        'api_key' => 'CHANGE_ME_NETWORK_API_KEY',
        'outlet_reference' => 'CHANGE_ME_OUTLET_REFERENCE',
    ],
];
