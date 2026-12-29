<?php

return [
    'paths' => [
        'api/anti-fraud',
        'api/pin-request',
        'api/pin-approve',
        'api/sync-user',
        'api/callback',
        'api/unsubscribe-url',
        'api/send-sms',
        'api/send-sms-test',
        'api/get-ip',
    ],
    'allowed_methods' => ['GET', 'POST'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
