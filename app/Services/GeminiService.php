<?php

namespace App\Services;

use Gemini\Laravel\Facades\Gemini;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    /**
     * Generate AI response using Gemini.
     */
    public function generateResponse(string $prompt, string $systemInstruction = ''): ?string
    {
        try {
            $model = Gemini::chat();
            
            if ($systemInstruction) {
                // In some Gemini versions/packages, system instructions are handled differently.
                // For simplicity in this first iteration, we prepend it to the prompt if not supported directly.
                $fullPrompt = "Instructions:\n{$systemInstruction}\n\nUser Question:\n{$prompt}";
            } else {
                $fullPrompt = $prompt;
            }

            $result = Gemini::geminiPro()->generateContent($fullPrompt);
            
            return $result->text();
        } catch (\Exception $e) {
            Log::error('Gemini API Error: ' . $e->getMessage());
            return null;
        }
    }
}
