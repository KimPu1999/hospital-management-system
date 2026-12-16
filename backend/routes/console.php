<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', static function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('medicore:redis-check', static function (): int {
    $key = 'medicore:health:redis:'.bin2hex(random_bytes(8));
    try {
        $connection = Redis::connection('default');
        $connection->setex($key, 30, 'ok');
        if ($connection->get($key) !== 'ok') {
            $this->error('Redis read-back failed.');
            return 1;
        }
        $this->info('Redis PING and temporary key read/write passed.');
        return 0;
    } finally {
        try {
            Redis::connection('default')->del($key);
        } catch (Throwable) {
            // Preserve the original connectivity failure and avoid touching other keys.
        }
    }
})->purpose('Verify MEDICORE Redis connectivity without modifying unrelated keys');

Schedule::command('medicore:redis-check')
    ->hourly()
    ->withoutOverlapping(10)
    ->onOneServer();
