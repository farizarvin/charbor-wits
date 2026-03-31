<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/telegram', [\App\Http\Controllers\TelegramController::class, 'index'])->name('telegram.index');
    Route::get('/telegram/status', [\App\Http\Controllers\TelegramController::class, 'status'])->name('telegram.status');
    Route::post('/telegram/save-token', [\App\Http\Controllers\TelegramController::class, 'saveToken'])->name('telegram.save-token');
    Route::post('/telegram/set-webhook', [\App\Http\Controllers\TelegramController::class, 'setWebhook'])->name('telegram.set-webhook');
    Route::post('/telegram/generate-webchat-token', [\App\Http\Controllers\TelegramController::class, 'generateWebchatToken'])->name('telegram.generate-webchat-token');

    // WhatsApp Connection
    Route::get('/whatsapp', [\App\Http\Controllers\WhatsAppConnectionController::class, 'index'])->name('whatsapp.index');
    Route::get('/whatsapp/status', [\App\Http\Controllers\WhatsAppConnectionController::class, 'status'])->name('whatsapp.status');
    Route::post('/whatsapp/connect', [\App\Http\Controllers\WhatsAppConnectionController::class, 'connect'])->name('whatsapp.connect');
    Route::post('/whatsapp/disconnect', [\App\Http\Controllers\WhatsAppConnectionController::class, 'disconnect'])->name('whatsapp.disconnect');

    // Inbox
    Route::get('/inbox', [\App\Http\Controllers\InboxController::class, 'index'])->name('inbox.index');
    Route::get('/inbox/poll', [\App\Http\Controllers\InboxController::class, 'poll'])->name('inbox.poll');
    Route::get('/inbox/{conversation}', [\App\Http\Controllers\InboxController::class, 'show'])->name('inbox.show');
    Route::post('/inbox/{conversation}/reply', [\App\Http\Controllers\InboxController::class, 'reply'])->name('inbox.reply');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Bot Settings & Knowledge Base
    Route::get('/bot-settings', [\App\Http\Controllers\BotSettingController::class, 'index'])->name('bot-settings.index');
    Route::post('/bot-settings', [\App\Http\Controllers\BotSettingController::class, 'store'])->name('bot-settings.store');
    
    // Fetch JSON Data for Vue Endpoint
    Route::get('/knowledge-base/data', [\App\Http\Controllers\KnowledgeBaseController::class, 'data'])->name('knowledge-base.data');

    Route::resource('knowledge-base', \App\Http\Controllers\KnowledgeBaseController::class)->except(['create', 'edit', 'show']);
    Route::post('knowledge-base/upload-pdf', [\App\Http\Controllers\KnowledgeBaseController::class, 'uploadPdf'])->name('knowledge-base.upload-pdf');
});

require __DIR__.'/auth.php';
