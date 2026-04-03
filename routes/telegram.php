<?php

use Illuminate\Support\Facades\Route;
use Telegram\Bot\Laravel\Http\Controllers\WebhookController;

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
Route::post('/telegram/webhook', WebhookController::class)->middleware('telegram.webhook');

// Optional: Route untuk testing
Route::get('/telegram/test', function () {
    return response()->json(['status' => 'ok', 'bot' => 'KopiBot']);
});
