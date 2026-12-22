<?php

return [
    'host' => env('REVERB_SERVER_HOST', '127.0.0.1'),
    'port' => (int) env('REVERB_SERVER_PORT', 8080),
    'hostname' => env('REVERB_HOST', '127.0.0.1'),
    'max_request_size' => (int) env('REVERB_MAX_REQUEST_SIZE', 10_000),
    'options' => ['tls' => []],
    'scaling' => [
        'enabled' => (bool) env('REVERB_SCALING_ENABLED', false),
        'channel' => env('REVERB_SCALING_CHANNEL', 'reverb'),
        'server' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int) env('REDIS_PORT', 6379),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'database' => (int) env('REDIS_DB', 0),
        ],
    ],
    'apps' => [
        'provider' => 'config',
        'apps' => [[
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => (int) env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            'allowed_origins' => array_filter(explode(',', (string) env('REVERB_ALLOWED_ORIGINS', 'http://127.0.0.1:3000,http://127.0.0.1:3001,http://127.0.0.1:3002'))),
            'ping_interval' => (int) env('REVERB_APP_PING_INTERVAL', 60),
            'activity_timeout' => (int) env('REVERB_APP_ACTIVITY_TIMEOUT', 30),
            'max_message_size' => (int) env('REVERB_APP_MAX_MESSAGE_SIZE', 10_000),
            'max_connections' => (int) env('REVERB_APP_MAX_CONNECTIONS', 0) ?: null,
        ]],
    ],
];
