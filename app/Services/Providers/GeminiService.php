<?php

namespace App\Services\Providers;

use App\Services\Interfaces\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use Exception;

class GeminiService implements AIProviderInterface
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('ai.gemini.api_key');
        $this->model = config('ai.gemini.model');
        $this->baseUrl = config('ai.gemini.base_url');
    }

    /**
     * Generate response via Gemini API.
     */
    public function generate(string $prompt): array
    {
        try {
            if (!$this->apiKey) {
                throw new Exception('Gemini API Key is not configured.');
            }

            $timeout = config('ai.settings.timeout', 20);

            $endpoint = "{$this->baseUrl}{$this->model}:generateContent?key={$this->apiKey}";

            $response = Http::timeout($timeout)->withHeaders([
                'Content-Type' => 'application/json',
            ])->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ]
            ]);

            if ($response->failed()) {
                $errorData = $response->json();
                $errorMessage = $errorData['error']['message'] ?? 'Unknown Gemini API error';
                throw new Exception($errorMessage);
            }

            $data = $response->json();
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

            if (empty($text)) {
                throw new Exception('Empty response from Gemini API.');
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
