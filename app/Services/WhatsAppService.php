<?php

namespace App\Services;

use App\Models\BotSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $instance;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('EVOLUTION_API_URL', 'http://localhost:8080'), '/');
        $this->apiKey = env('EVOLUTION_API_KEY', 'wits_native_key_123');
        $this->instance = env('EVOLUTION_INSTANCE_NAME', 'wits_bot');
    }

    /**
     * Send a WhatsApp message via Evolution API.
     */
    public function sendMessage(string $phone, string $message, ?string $device = null): bool
    {
        try {
            // Evolution API uses number@s.whatsapp.net format or just number
            // Ensure phone is cleaned
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/message/sendText/{$this->instance}", [
                'number' => $cleanPhone,
                'text' => $message,
                'delay' => 1200,
                'linkPreview' => true
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp message sent via Evolution to {$phone}");
                return true;
            }

            Log::error("Evolution API Error: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("WhatsApp Service Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send typing indicator.
     */
    public function sendTypingIndicator(string $phone, ?string $device = null): void
    {
        try {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            
            Http::withHeaders([
                'apikey' => $this->apiKey,
            ])->post("{$this->baseUrl}/chat/presenceUpdate/{$this->instance}", [
                'number' => $cleanPhone,
                'presence' => 'composing'
            ]);
        } catch (\Exception $e) {
            Log::debug("Typing indicator failed: " . $e->getMessage());
        }
    }
}
