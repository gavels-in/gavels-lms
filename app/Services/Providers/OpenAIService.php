<?php

namespace App\Services\Providers;

use App\Services\Interfaces\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use Exception;

class OpenAIService implements AIProviderInterface
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('ai.openai.api_key');
        $this->model = config('ai.openai.model');
        $this->baseUrl = config('ai.openai.base_url');
    }

    /**
     * Generate response via OpenAI API.
     */
    public function generate(string $prompt): array
    {
        try {
            if (!$this->apiKey) {
                throw new Exception('OpenAI API Key is not configured.');
            }

            $timeout = config('ai.settings.timeout', 20);

            $response = Http::timeout($timeout)->withToken($this->apiKey)
                ->post($this->baseUrl . 'chat/completions', [
                'model' => $this->model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
            ]);

            if ($response->failed()) {
                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'Unknown OpenAI API error';
                throw new Exception($errorMessage);
            }

            $data = $response->json();
            $text = $data['choices'][0]['message']['content'] ?? '';

            if (empty($text)) {
                throw new Exception('Empty response from OpenAI API.');
            }

            return [
                'success' => true,
                'message' => $text,
                'error' => null,
            ];

        }
        catch (Exception $e) {
            return [
                'success' => false,
                'message' => null,
                'error' => $e->getMessage(),
            ];
        }
    }
}
