<?php

namespace App\Http\Controllers;

use App\Models\BotSetting;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TelegramController extends Controller
{
    public function index()
    {
        $userId = auth()->id();
        $token  = BotSetting::getForUser($userId, 'telegram_token');

        $botInfo     = null;
        $webhookInfo = null;

        if ($token) {
            $svc         = new TelegramService($token);
            $botInfo     = $svc->getBotInfo();
            $webhookInfo = $svc->getWebhookInfo();
        }

        // Ambil token web chat
        $webchatToken = BotSetting::getForUser($userId, 'webchat_token');

        return Inertia::render('Telegram/Index', [
            'savedToken'  => $token,
            'botInfo'     => $botInfo,
            'webhookInfo' => $webhookInfo,
            'webhookUrl'  => url("/api/telegram/webhook/{$userId}"),
            'webchatToken'=> $webchatToken,
        ]);
    }

    /**
     * Save the Telegram bot token for the current user.
     */
    public function saveToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string|min:20',
        ]);

        $userId = auth()->id();
        $token  = $request->input('token');

        // Verify token with Telegram before saving
        $svc     = new TelegramService($token);
        $botInfo = $svc->getBotInfo();

        if (!$botInfo) {
            return response()->json(['error' => 'Token tidak valid. Pastikan token dari @BotFather sudah benar.'], 422);
        }

        BotSetting::setForUser($userId, 'telegram_token', $token);

        return response()->json([
            'message' => 'Token berhasil disimpan!',
            'bot'     => $botInfo,
        ]);
    }

    /**
     * Get bot status and webhook info.
     */
    public function status()
    {
        $userId = auth()->id();
        $token  = BotSetting::getForUser($userId, 'telegram_token');

        if (!$token) {
            return response()->json(['bot' => null, 'webhook' => null]);
        }

        $svc = new TelegramService($token);

        return response()->json([
            'bot'     => $svc->getBotInfo(),
            'webhook' => $svc->getWebhookInfo(),
        ]);
    }

    /**
     * Set the webhook URL to this user's unique endpoint.
     */
    public function setWebhook()
    {
        $userId = auth()->id();
        $token  = BotSetting::getForUser($userId, 'telegram_token');

        if (!$token) {
            return response()->json(['error' => 'Token belum disimpan.'], 422);
        }

        $webhookUrl = url("/api/telegram/webhook/{$userId}");
        $svc        = new TelegramService($token);
        $success    = $svc->setWebhook($webhookUrl);

        return response()->json([
            'success' => $success,
            'url'     => $webhookUrl,
        ]);
    }

    /**
     * Generate a new unique Web Chat Token for the user.
     */
    public function generateWebchatToken()
    {
        $userId = auth()->id();
        $token  = \Illuminate\Support\Str::uuid()->toString();

        BotSetting::setForUser($userId, 'webchat_token', $token);

        return response()->json([
            'message' => 'Token Web Chat baru berhasil dibuat!',
            'token'   => $token,
        ]);
    }
}
