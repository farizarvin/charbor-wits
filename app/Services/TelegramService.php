<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    protected string $token;
    protected string $baseUrl;

    public function __construct(string $token)
    {
        $this->token   = $token;
        $this->baseUrl = "https://api.telegram.org/bot{$this->token}";
    }

    /**
     * Send a text message to a Telegram chat.
     */
    public function sendMessage(int|string $chatId, string $text): bool
    {
        try {
            $response = Http::timeout(30)->post("{$this->baseUrl}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => $text,
                'parse_mode' => 'Markdown',
            ]);

            if ($response->failed()) {
                Log::error('Telegram sendMessage Error: ' . $response->body());
                return false;
            }

            Log::info("Telegram message sent to chat {$chatId}");
            return true;
        } catch (\Exception $e) {
            Log::error('Telegram Service Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send "typing..." indicator to a Telegram chat.
     */
    public function sendTypingIndicator(int|string $chatId): void
    {
        try {
            Http::timeout(10)->post("{$this->baseUrl}/sendChatAction", [
                'chat_id' => $chatId,
                'action'  => 'typing',
            ]);
        } catch (\Exception $e) {
            Log::debug('Telegram typing indicator failed: ' . $e->getMessage());
        }
    }

    /**
     * Get bot info (name, username).
     */
    public function getBotInfo(): ?array
    {
        try {
            $response = Http::timeout(30)->get("{$this->baseUrl}/getMe");
            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            }
        } catch (\Exception $e) {
            Log::error('Telegram getMe Error: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Set webhook URL for this bot.
     */
    public function setWebhook(string $url): bool
    {
        try {
            $response = Http::timeout(30)->post("{$this->baseUrl}/setWebhook", [
                'url' => $url,
            ]);
            return $response->successful() && $response->json('ok');
        } catch (\Exception $e) {
            Log::error('Telegram setWebhook Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get current webhook info.
     */
    public function getWebhookInfo(): ?array
    {
        try {
            $response = Http::timeout(30)->get("{$this->baseUrl}/getWebhookInfo");
            if ($response->successful()) {
                return $response->json('result');
            }
        } catch (\Exception $e) {
            Log::error('Telegram getWebhookInfo Error: ' . $e->getMessage());
        }
        return null;
    }
}
