<?php

namespace App\Services;

use App\Services\Interfaces\AIProviderInterface;
use App\Services\Providers\GeminiService;
use App\Services\Providers\OpenAIService;
use Exception;

class AIService
{
    /**
     * Generate a response based on the default provider.
     *
     * @param string $prompt
     * @return array
     */
    public function generate(string $prompt): array
    {
        try {
            $provider = $this->resolveProvider();
            return $provider->generate($prompt);
        }
        catch (Exception $e) {
            return [
                'success' => false,
                'message' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Resolve the configured AI provider.
     *
     * @return AIProviderInterface
     * @throws Exception
     */
    protected function resolveProvider(): AIProviderInterface
    {
        $default = config('ai.provider', 'gemini');

        return match ($default) {
                'gemini' => new GeminiService(),
                'openai' => new OpenAIService(),
                default => throw new Exception("AI Provider [{$default}] not supported."),
            };
    }
}
