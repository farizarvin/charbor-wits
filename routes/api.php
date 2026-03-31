<?php

use App\Http\Controllers\Api\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::post('/telegram/webhook/{user}', [\App\Http\Controllers\Api\TelegramWebhookController::class, 'handle']);
Route::post('/whatsapp/webhook', [\App\Http\Controllers\Api\WhatsAppWebhookController::class, 'handle']);

// Web Chat (Public CORS-enabled Endpoints)
Route::post('/webchat/{token}/send', [\App\Http\Controllers\Api\WebchatApiController::class, 'send']);
Route::get('/webchat/{token}/poll', [\App\Http\Controllers\Api\WebchatApiController::class, 'poll']);
