<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', static function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
