<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatBotManager;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Handle incoming webhook requests from GOWA.
     *
     * Payload structure:
     * {
     *   "event": "message",
     *   "device_id": "628xxx@s.whatsapp.net",
     *   "payload": {
     *     "id": "...",
     *     "chat_id": "628xxx@s.whatsapp.net",
     *     "from": "628xxx@s.whatsapp.net",
     *     "from_name": "John Doe",
     *     "body": "Hello!",
     *     "is_from_me": false,
     *     "timestamp": "2023-10-15T10:30:00Z"
     *   }
     * }
     */
    public function handle(Request $request)
    {
        // 1. Verify HMAC signature
        if (!$this->verifySignature($request)) {
            Log::warning('GOWA Webhook: Invalid signature');
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $event = $request->input('event');

        // Only handle text messages
        if ($event !== 'message') {
            return response()->json(['status' => 'skipped']);
        }

        $payload = $request->input('payload', []);

        $chatId   = $payload['chat_id'] ?? null;
        $from     = $payload['from'] ?? null;
        $fromName = $payload['from_name'] ?? 'Unknown';
        $body     = $payload['body'] ?? null;
        $isFromMe = $payload['is_from_me'] ?? false;

        // Skip messages sent by ourselves or without text/chatId
        if ($isFromMe || !$chatId || !$body) {
            return response()->json(['status' => 'skipped']);
        }

        // Extract clean phone number from JID (e.g. "628123456789@s.whatsapp.net" -> "628123456789")
        $phone = explode('@', $from ?? $chatId)[0];

        try {
            // For now, assign to user ID 1 (same pattern as TelegramWebhookController)
            $userId = 1;

            // 2. Upsert conversation
            $conversation = Conversation::firstOrCreate(
                ['user_id' => $userId, 'chat_id' => $phone, 'platform' => 'whatsapp'],
                [
                    'contact_name'     => $fromName,
                    'contact_username' => $phone,
                ]
            );

            // Update contact name if changed
            if ($conversation->contact_name !== $fromName) {
                $conversation->update([
                    'contact_name' => $fromName,
                ]);
            }

            // 3. Store incoming message
            Message::create([
                'conversation_id' => $conversation->id,
                'body'            => $body,
                'direction'       => 'in',
                'sender'          => 'user',
            ]);

            // 4. Check admin override (if admin replied in last 60 min, skip bot)
            $lastAdminReply = Message::where('conversation_id', $conversation->id)
                ->where('sender', 'admin')
                ->latest()
                ->first();

            if ($lastAdminReply && $lastAdminReply->created_at->diffInMinutes(now()) < 60) {
                $conversation->increment('unread_count');
                $conversation->update(['last_message_at' => now()]);
                Log::info("Bot skipped replying to WhatsApp {$phone} because Admin is overriding.");
                return response()->json(['status' => 'override_by_admin']);
            }

            // Update inbox stats
            $conversation->increment('unread_count');
            $conversation->update(['last_message_at' => now()]);

            // 5. Forward to AI bot
            $whatsappSvc = app(WhatsAppService::class);

            $botManager = app(ChatBotManager::class);
            $aiResponse = $botManager->handleIncomingMessage([
                'chatId' => $phone,
                'body'   => $body,
            ], $userId, $conversation->id);

            // 6. Send AI reply back via WhatsApp
            if ($aiResponse) {
                $whatsappSvc->sendMessage($phone, $aiResponse);
            }

        } catch (\Exception $e) {
            Log::error('GOWA Webhook Error: ' . $e->getMessage());
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Verify HMAC SHA256 signature from GOWA webhook.
     */
    protected function verifySignature(Request $request): bool
    {
        $secret = env('GOWA_WEBHOOK_SECRET', 'gowa_webhook_secret_123');
        $signature = $request->header('X-Hub-Signature-256');

        // If no secret configured, skip verification
        if (empty($secret)) {
            return true;
        }

        // If secret is set but no signature header, reject
        if (!$signature) {
            return false;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
