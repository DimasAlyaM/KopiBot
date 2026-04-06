<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TelegramWebhookController;

/*
|--------------------------------------------------------------------------
| Telegram Webhook Routes
|--------------------------------------------------------------------------
|
| Here you can define the webhook routes for your Telegram bot.
| The webhook is used to receive updates from Telegram.
|
*/

// Webhook endpoint untuk menerima update dari Telegram
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Optional: Route untuk testing
Route::get('/telegram/test', function () {
    return response()->json(['status' => 'ok', 'bot' => 'KopiBot']);
});
