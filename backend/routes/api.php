<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SecurityController;
Route::prefix('v1')->group(function () {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/ready', [HealthController::class, 'ready']);
    Route::get('/version', [HealthController::class, 'version']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/auth/mfa/status', [AuthController::class, 'mfaStatus']);
        Route::get('/auth/sessions', [AuthController::class, 'sessions']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::get('/security/overview', [SecurityController::class, 'overview']);
        Route::get('/security/events', [SecurityController::class, 'events']);
        Route::get('/security/policies', [SecurityController::class, 'policies']);
        Route::get('/users', fn()=>response()->json(['success'=>true,'data'=>[],'meta'=>['pagination'=>['page'=>1,'per_page'=>25,'total'=>0]]]));
        Route::get('/roles', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/permissions', fn()=>response()->json(['success'=>true,'data'=>[]]));
    });
    Route::post('/auth/forgot-password', fn()=>response()->json(['success'=>true,'message'=>'If the account exists, recovery instructions will be sent.']));
    Route::post('/auth/reset-password', fn()=>response()->json(['success'=>true,'message'=>'Password reset request accepted for processing.']));
});

