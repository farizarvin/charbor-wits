<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DeepSeekService
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey  = config('services.deepseek.api_key');
        $this->model   = config('services.deepseek.model', 'deepseek/deepseek-chat');
        $this->baseUrl = config('services.deepseek.base_url', 'https://openrouter.ai/api/v1');
    }

    /**
     * Generate AI response using DeepSeek via OpenRouter (or direct API).
     */
    public function generateResponse(string $prompt, string $systemInstruction = ''): ?string
    {
        try {
            $messages = [];

            if ($systemInstruction) {
                $messages[] = [
                    'role'    => 'system',
                    'content' => $systemInstruction,
                ];
            }

            $messages[] = [
                'role'    => 'user',
                'content' => $prompt,
            ];

            $response = Http::withToken($this->apiKey)
                ->withHeaders([
                    'HTTP-Referer' => config('app.url', 'http://localhost'),
                    'X-Title'      => config('app.name', 'Chatbot'),
                ])
                ->timeout(60)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model'    => $this->model,
                    'messages' => $messages,
                ]);

            if ($response->failed()) {
                Log::error('DeepSeek API Error: ' . $response->body());
                return null;
            }

            return $response->json('choices.0.message.content');
        } catch (\Exception $e) {
            Log::error('DeepSeek API Exception: ' . $e->getMessage());
            return null;
        }
    }
}
