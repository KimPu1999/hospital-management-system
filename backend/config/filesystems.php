<?php

return [
    'default' => env('FILESYSTEM_DISK', 'private'),
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => true],
        'private' => ['driver' => 'local', 'root' => storage_path('app/private'), 'throw' => true],
        'quarantine' => ['driver' => 'local', 'root' => storage_path('app/quarantine'), 'throw' => true],
        'reports' => ['driver' => 'local', 'root' => storage_path('app/reports'), 'throw' => true],
        'attachments' => ['driver' => 'local', 'root' => storage_path('app/attachments'), 'throw' => true],
        'backups' => ['driver' => 'local', 'root' => storage_path('app/backups'), 'throw' => true],
        'public' => ['driver' => 'local', 'root' => storage_path('app/public'), 'url' => env('APP_URL').'/storage', 'visibility' => 'public', 'throw' => false],
        's3' => ['driver' => 's3', 'key' => env('AWS_ACCESS_KEY_ID'), 'secret' => env('AWS_SECRET_ACCESS_KEY'), 'region' => env('AWS_DEFAULT_REGION', 'us-east-1'), 'bucket' => env('AWS_BUCKET'), 'url' => env('AWS_URL'), 'endpoint' => env('AWS_ENDPOINT'), 'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false), 'throw' => true],
        's3-private' => ['driver' => 's3', 'key' => env('PRIVATE_STORAGE_ACCESS_KEY', env('AWS_ACCESS_KEY_ID')), 'secret' => env('PRIVATE_STORAGE_SECRET_KEY', env('AWS_SECRET_ACCESS_KEY')), 'region' => env('AWS_DEFAULT_REGION', 'us-east-1'), 'bucket' => env('PRIVATE_STORAGE_BUCKET', env('AWS_BUCKET')), 'endpoint' => env('PRIVATE_STORAGE_ENDPOINT', env('AWS_ENDPOINT')), 'use_path_style_endpoint' => env('PRIVATE_STORAGE_PATH_STYLE', true), 'throw' => true],
        's3-quarantine' => ['driver' => 's3', 'key' => env('PRIVATE_STORAGE_ACCESS_KEY', env('AWS_ACCESS_KEY_ID')), 'secret' => env('PRIVATE_STORAGE_SECRET_KEY', env('AWS_SECRET_ACCESS_KEY')), 'region' => env('AWS_DEFAULT_REGION', 'us-east-1'), 'bucket' => env('QUARANTINE_STORAGE_BUCKET', env('PRIVATE_STORAGE_BUCKET', env('AWS_BUCKET'))), 'endpoint' => env('PRIVATE_STORAGE_ENDPOINT', env('AWS_ENDPOINT')), 'use_path_style_endpoint' => env('PRIVATE_STORAGE_PATH_STYLE', true), 'throw' => true],
    ],
    'links' => [public_path('storage') => storage_path('app/public')],
];
