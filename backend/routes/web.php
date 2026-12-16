<?php

use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => response()->json([
    'success' => true,
    'service' => 'medicore-api',
    'runtime' => 'laravel',
]));
