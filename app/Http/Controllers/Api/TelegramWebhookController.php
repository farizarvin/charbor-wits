<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatBotManager;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    /**
     * Handle incoming webhook requests from Telegram API.
     */
    public function handle(Request $request)
    {
        // Pastikan format webhook minimal berisi object "message"
        if (!$request->has('message')) {
            return response()->json(['status' => 'skipped']);
        }

        $messageData = $request->input('message');
        
        $chatId   = $messageData['chat']['id'] ?? null;
        $text     = $messageData['text'] ?? null;
        $fromId   = $messageData['from']['id'] ?? null;
        $fromName = trim(($messageData['from']['first_name'] ?? '') . ' ' . ($messageData['from']['last_name'] ?? ''));
        $username = $messageData['from']['username'] ?? null;

        // Validasi: hanya memproses request pesan text biasa (bukan foto, grup, sistem)
        if (!$chatId || !$text) {
            return response()->json(['status' => 'skipped']);
        }

        try {
            // Ambil token bot dari database (di sini kita asumsikan 1 admin user, ID=1)
            // Atau Anda dapat menangkap {token} dari webhook URL route, di sini via default query user=1
            $userId = 1; 
            if ($request->has('user_id')) {
                $userId = $request->input('user_id');
            }

            $token = BotSetting::getForUser($userId, 'telegram_token');
            if (!$token) {
                Log::warning("Telegram Webhook received but no token configured for User $userId");
                return response()->json(['status' => 'no_token_configured']);
            }

            // 1. Catat ke tabel Inbox (Conversation & Message)
            $conversation = Conversation::firstOrCreate(
                ['user_id' => $userId, 'chat_id' => $chatId, 'platform' => 'telegram'],
                [
                    'contact_name'     => $fromName ?: 'Unknown User',
                    'contact_username' => $username,
                ]
            );

            // Update nama kontak jika berubah
            if ($conversation->contact_name !== $fromName || $conversation->contact_username !== $username) {
                $conversation->update([
                    'contact_name'     => $fromName ?: 'Unknown User',
                    'contact_username' => $username,
                ]);
            }

            // Insert pesan masuk (dari User)
            Message::create([
                'conversation_id' => $conversation->id,
                'body'            => $text,
                'direction'       => 'in',
                'sender'          => 'user',
            ]);

            // Cek Mode Override: Jika Admin baru saja membalas secara manual (< 1 jam terakhir), 
            // biarkan Admin menangani chat ini tanpa campur tangan bot AI.
            $lastAdminReply = Message::where('conversation_id', $conversation->id)
                ->where('sender', 'admin')
                ->latest()
                ->first();

            if ($lastAdminReply && $lastAdminReply->created_at->diffInMinutes(now()) < 60) {
                // Update badge & waktu agar Admin diberitahu ada balasan baru
                $conversation->increment('unread_count');
                $conversation->update(['last_message_at' => now()]);
                Log::info("Bot skipped replying to Chat $chatId because Admin is overriding.");
                return response()->json(['status' => 'override_by_admin']);
            }

            // Update statistik masuk baru jika bot menangani
            $conversation->increment('unread_count');
            $conversation->update(['last_message_at' => now()]);


            // 2. Teruskan pesan ke AI (ChatBotManager / RAGService)
            // Gimmick: bot sedang "mengetik..." bisa dipindah ke manager atau di sini (opsional)
            $telegramSvc = new TelegramService($token);
            $telegramSvc->sendTypingIndicator($chatId);

            $botManager = app(\App\Services\ChatBotManager::class);
            $aiResponse = $botManager->handleIncomingMessage([
                'chatId' => $chatId,
                'body'   => $text,
                'token'  => $token,
            ], $userId, $conversation->id);

            // Jika AI membalas, kita kirimkan via Telegram API
            if ($aiResponse) {
                $telegramSvc->sendMessage($chatId, $aiResponse);
            }

        } catch (\Exception $e) {
            Log::error('Webhook Handling Error: ' . $e->getMessage());
        }

        // Response default agar backend Telegram tidak auto-retry webhook terus-menerus
        return response()->json(['status' => 'ok']);
    }
}
