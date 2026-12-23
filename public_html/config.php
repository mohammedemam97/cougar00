<?php
// COUGAR Hostinger configuration.
// Replace the database values with the credentials from hPanel > Databases > Management.
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'u168649699_Cougar',
        'user' => 'u168649699_Emam99',
        'pass' => 'Emaaam321',
        'charset' => 'utf8mb4',
    ],
    'site_url' => 'https://cougar.moustafasalama.com', // Set explicitly; do not derive payment redirects from Host headers
    'timezone' => 'Asia/Dubai',
    'smtp' => [
        'host' => 'smtp.hostinger.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'contact@cougar.moustafasalama.com',
        'password' => 'Emam@1997',
        'from_email' => 'contact@cougar.moustafasalama.com',
        'from_name' => 'COUGAR Website',
        'to_email' => 'contact@cougar.moustafasalama.com',
    ],
    'security_secret' => '', // Optional random secret; if blank, a server-side derived secret is used
    'network' => [
        // N-Genius / Network International service account credentials.
        // Keep these server-side only. Never put them in JavaScript.
        'environment' => 'sandbox', // sandbox | production
        'api_key' => 'CHANGE_ME_NETWORK_API_KEY',
        'outlet_reference' => 'CHANGE_ME_OUTLET_REFERENCE',
    ],
];
