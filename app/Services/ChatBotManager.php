<?php

namespace App\Services;

use App\Models\BotSetting;
use App\Models\Message;
use Illuminate\Support\Facades\Log;

class ChatBotManager
{
    public function __construct(
        protected DeepSeekService $deepseek,
        protected RAGService $rag
    ) {}

    public function handleIncomingMessage(array $data, int $userId, ?int $conversationId = null): ?string
    {
        $chatId      = $data['chatId'] ?? null;
        $messageBody = $data['body'] ?? '';
        
        if (!$messageBody) {
            return null;
        }

        // 1. RAG context (per user KB)
        $context = $this->rag->searchContext($messageBody, $userId);

        // 2. System prompt
        $systemPrompt = BotSetting::getForUser($userId, 'system_prompt', 'You are a helpful assistant.');

        // 3. Build prompt
        $finalPrompt = "Context from Knowledge Base:\n{$context}\n\nUser says: {$messageBody}";

        // 4. AI response
        $aiResponse = $this->deepseek->generateResponse($finalPrompt, $systemPrompt);

        if ($aiResponse && $conversationId) {
            // Save bot reply to messages table
            Message::create([
                'conversation_id' => $conversationId,
                'body'            => $aiResponse,
                'direction'       => 'out',
                'sender'          => 'bot',
            ]);
        } elseif (!$aiResponse) {
            Log::warning("Could not generate AI response (user {$userId})");
        }

        return $aiResponse;
    }
}
