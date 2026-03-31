<?php

namespace App\Http\Controllers;

use App\Models\BotSetting;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InboxController extends Controller
{
    /**
     * List all conversations for the authenticated admin.
     */
    public function index()
    {
        $conversations = Conversation::where('user_id', auth()->id())
            ->with('latestMessage')
            ->orderByDesc('last_message_at')
            ->get();

        // Bagi data menjadi dua tab: Telegram dan Webchat
        $telegramChats = $conversations->where('platform', 'telegram')->values();
        $webchatChats = $conversations->where('platform', 'webchat')->values();

        return Inertia::render('Inbox/Index', [
            'conversationsTelegram' => $telegramChats,
            'conversationsWebchat'  => $webchatChats,
        ]);
    }

    /**
     * Get messages for a specific conversation (JSON for polling).
     */
    public function show(Conversation $conversation)
    {
        $this->authorizeConversation($conversation);

        // Mark as read
        $conversation->update(['unread_count' => 0]);

        return response()->json([
            'conversation' => $conversation,
            'messages'     => $conversation->messages()->get(),
        ]);
    }

    /**
     * Send a manual reply from admin to Telegram user.
     */
    public function reply(Request $request, Conversation $conversation)
    {
        $this->authorizeConversation($conversation);

        $request->validate(['body' => 'required|string|max:4096']);

        $userId = auth()->id();

        if ($conversation->platform === 'telegram') {
            $token = BotSetting::getForUser($userId, 'telegram_token');

            if (!$token) {
                return response()->json(['error' => 'Token Telegram belum dikonfigurasi.'], 422);
            }

            $svc     = new TelegramService($token);
            $success = $svc->sendMessage($conversation->chat_id, $request->body);

            if (!$success) {
                return response()->json(['error' => 'Gagal mengirim pesan ke Telegram.'], 500);
            }
        } elseif ($conversation->platform === 'whatsapp') {
            $svc     = app(\App\Services\WhatsAppService::class);
            $success = $svc->sendMessage($conversation->chat_id, $request->body);

            if (!$success) {
                return response()->json(['error' => 'Gagal mengirim pesan ke WhatsApp.'], 500);
            }
        }
        // Jika webchat, tidak perlu call service API ekstrenal, DB local sufficient.

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'body'            => $request->body,
            'direction'       => 'out',
            'sender'          => 'admin',
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json(['message' => $message]);
    }

    /**
     * Get fresh conversation list for polling (JSON).
     */
    public function poll()
    {
        $conversations = Conversation::where('user_id', auth()->id())
            ->with('latestMessage')
            ->orderByDesc('last_message_at')
            ->get();

        return response()->json($conversations);
    }

    private function authorizeConversation(Conversation $conversation): void
    {
        abort_if($conversation->user_id !== auth()->id(), 403);
    }
}
