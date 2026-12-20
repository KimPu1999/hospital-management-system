<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/login', function (Request $request) {
    return response()->json(['success' => false, 'message' => 'Authentication is required.', 'code' => 'UNAUTHENTICATED'], 401);
})->name('login');

Route::get('/', static fn () => response()->json([
    'success' => true,
    'service' => 'medicore-api',
    'runtime' => 'laravel',
]));
