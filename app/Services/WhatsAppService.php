<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $baseUrl;
    protected ?string $basicAuth;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('GOWA_API_URL', 'http://localhost:3000'), '/');
        $this->basicAuth = env('GOWA_BASIC_AUTH'); // format: "user:pass" or empty
    }

    /**
     * Build an HTTP client with optional Basic Auth.
     */
    protected function http()
    {
        $client = Http::baseUrl($this->baseUrl)
            ->acceptJson()
            ->asJson();

        if ($this->basicAuth && str_contains($this->basicAuth, ':')) {
            [$user, $pass] = explode(':', $this->basicAuth, 2);
            $client = $client->withBasicAuth($user, $pass);
        }

        return $client;
    }

    /**
     * Send a WhatsApp text message via GOWA API.
     */
    public function sendMessage(string $phone, string $message, ?string $device = null): bool
    {
        try {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

            $payload = [
                'phone' => $cleanPhone,
                'message' => $message,
            ];

            $request = $this->http();

            // If a specific device is being used, set the header
            if ($device) {
                $request = $request->withHeaders(['X-Device-Id' => $device]);
            }

            $response = $request->post('/send/message', $payload);

            if ($response->successful()) {
                Log::info("WhatsApp message sent via GOWA to {$phone}");
                return true;
            }

            Log::error("GOWA API Error: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("WhatsApp Service Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send typing indicator (not supported by GOWA REST API, no-op).
     */
    public function sendTypingIndicator(string $phone, ?string $device = null): void
    {
        // GOWA does not expose a typing indicator REST endpoint.
        // This is a no-op to maintain interface compatibility.
    }
}
