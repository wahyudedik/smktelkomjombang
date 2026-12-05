<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstagramController;
use App\Http\Controllers\ZKTecoIClockController;

// Instagram OAuth Callback (for receiving access token from Meta)
Route::get('/instagram/callback', [InstagramController::class, 'handleOAuthCallback'])->name('instagram.callback');

// Instagram Webhook Endpoints (for Meta verification & notifications)
Route::get('/instagram/webhook', [InstagramController::class, 'verifyWebhook'])->name('instagram.webhook.verify');
Route::post('/instagram/webhook', [InstagramController::class, 'handleWebhook'])
    ->middleware('throttle:webhook') // Max 120 requests/minute (external webhook)
    ->name('instagram.webhook.handle');

// ZKTeco iClock Endpoints
Route::match(['GET', 'POST'], '/iclock/cdata', [ZKTecoIClockController::class, 'cdata'])
    ->middleware('throttle:device-api') // Max 120 requests/minute (ZKTeco device)
    ->name('zkteco.iclock.cdata');
Route::match(['GET', 'POST'], '/iclock/getrequest', [ZKTecoIClockController::class, 'getrequest'])
    ->middleware('throttle:device-api') // Max 120 requests/minute (ZKTeco device)
    ->name('zkteco.iclock.getrequest');
Route::match(['GET', 'POST'], '/iclock/devicecmd', [ZKTecoIClockController::class, 'devicecmd'])
    ->middleware('throttle:device-api') // Max 120 requests/minute (ZKTeco device)
    ->name('zkteco.iclock.devicecmd');

// ZKTeco Debug Endpoints (superadmin only — NEVER expose publicly)
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('/iclock/test', function () {
        return response()->json([
            'status' => 'ok',
            'message' => 'ZKTeco endpoint is accessible',
            'timestamp' => now(),
            'url' => url('/iclock/getrequest'),
        ]);
    })->name('zkteco.test');

    Route::get('/iclock/debug', function () {
        \Log::info('ZKTeco debug endpoint accessed', [
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'query' => request()->query(),
        ]);

        return response()->json([
            'status' => 'debug',
            'ip' => request()->ip(),
            'query' => request()->query(),
            'headers' => request()->headers->all(),
            'log' => 'Check storage/logs/laravel.log',
        ]);
    })->name('zkteco.debug');
});
