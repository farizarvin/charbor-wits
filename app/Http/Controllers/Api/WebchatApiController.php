<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatBotManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebchatApiController extends Controller
{
    /**
     * Resolve user_id from the provided public webchat_token.
     */
    private function resolveUserIdFromToken(string $token): ?int
    {
        $setting = BotSetting::where('key', 'webchat_token')
            ->where('value', $token)
            ->first();

        return $setting ? $setting->user_id : null;
    }

    /**
     * Send a message from Web Chat client to Backend.
     */
    public function send(Request $request, $token)
    {
        $request->validate([
            'client_id' => 'required|string|max:255', // UUID generated on client localStorage
            'name'      => 'nullable|string|max:255', // Optional visitor name
            'body'      => 'required|string|max:4096',
        ]);

        $userId = $this->resolveUserIdFromToken($token);
        if (!$userId) {
            return response()->json(['error' => 'Invalid or missing Webchat Token.'], 401);
        }

        $clientId = $request->input('client_id');
        $body     = $request->input('body');
        $name     = $request->input('name', 'Web Visitor');

        try {
            // Karena ini dari Webchat, chat_id direpresentasikan oleh clientId (string)
            // Namun di database, tabel `conversations.chat_id` bertipe BIGINT. 
            // Kita perlu memastikan tipe datanya cocok. 
            // Sebagai work-around, kita simpan client_id ini di contact_username atau ubah migration jika perlu.
            // Mari kita anggap kita convert UUID prefix (atau client mere-generate int) ke chat_id.
            // Paling mudah adalah me-require client untuk memberikan integer acak, ATAU kita pakai crc32() hash.
            $numericChatId = crc32($clientId);

            $conversation = Conversation::firstOrCreate(
                ['user_id' => $userId, 'chat_id' => $numericChatId, 'platform' => 'webchat'],
                [
                    'contact_name'     => $name,
                    'contact_username' => 'web_' . substr($clientId, 0, 8),
                ]
            );

            // Insert pesan dari pengunjung
            Message::create([
                'conversation_id' => $conversation->id,
                'body'            => $body,
                'direction'       => 'in',
                'sender'          => 'user',
            ]);

            // Cek Mode Override: Jika Admin baru saja membalas secara manual (< 1 jam terakhir), 
            $lastAdminReply = Message::where('conversation_id', $conversation->id)
                ->where('sender', 'admin')
                ->latest()
                ->first();

            if ($lastAdminReply && $lastAdminReply->created_at->diffInMinutes(now()) < 60) {
                $conversation->increment('unread_count');
                $conversation->update(['last_message_at' => now()]);
                return response()->json(['status' => 'sent', 'note' => 'Admin is active']);
            }

            // Update badge
            $conversation->increment('unread_count');
            $conversation->update(['last_message_at' => now()]);

            // Teruskan pesan ke AI
            $botManager = app(ChatBotManager::class);
            $botManager->handleIncomingMessage([
                'chatId' => $numericChatId,
                'body'   => $body,
            ], $userId, $conversation->id);

            return response()->json(['status' => 'sent']);
        } catch (\Exception $e) {
            Log::error('Webchat Send Error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to process message.'], 500);
        }
    }

    /**
     * Poll for newly generated messages for a specific webchat client.
     */
    public function poll(Request $request, $token)
    {
        $request->validate([
            'client_id' => 'required|string|max:255',
            'last_id'   => 'nullable|integer', // Get messages strictly after this ID
        ]);

        $userId = $this->resolveUserIdFromToken($token);
        if (!$userId) {
            return response()->json(['error' => 'Invalid or missing Webchat Token.'], 401);
        }

        $clientId      = $request->input('client_id');
        $numericChatId = crc32($clientId);
        $lastId        = $request->input('last_id', 0);

        $conversation = Conversation::where('user_id', $userId)
            ->where('chat_id', $numericChatId)
            ->where('platform', 'webchat')
            ->first();

        if (!$conversation) {
            return response()->json(['messages' => []]);
        }

        // Ambil pesan dari bot atau admin (direction = out) yang ID-nya lebih besar dari $lastId
        $messages = Message::where('conversation_id', $conversation->id)
            ->where('id', '>', $lastId)
            ->orderBy('id', 'asc')
            ->get();

        return response()->json(['messages' => $messages]);
    }
}
