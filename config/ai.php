<?php

return [

    /*
     |--------------------------------------------------------------------------
     | AI Provider Selection
     |--------------------------------------------------------------------------
     */
    'provider' => env('AI_PROVIDER', 'gemini'),

    /*
     |--------------------------------------------------------------------------
     | Provider Settings
     |--------------------------------------------------------------------------
     */
    'settings' => [
        'timeout' => 20,
        'max_input_tokens' => 2048,
        'max_output_tokens' => 1024,
    ],

    /*
     |--------------------------------------------------------------------------
     | Gemini Configuration
     |--------------------------------------------------------------------------
     */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-flash-latest'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta/models/',
    ],

    /*
     |--------------------------------------------------------------------------
     | OpenAI Configuration
     |--------------------------------------------------------------------------
     */
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-3.5-turbo'),
        'base_url' => 'https://api.openai.com/v1/',
    ],

];
