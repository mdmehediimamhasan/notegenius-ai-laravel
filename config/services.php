<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | NoteGenius AI providers. Server-wide keys are optional: each user can
    | also save their own keys in Settings, which take priority.
    */
    'groq' => [
        'key' => env('GROQ_API_KEY'),
        'models' => array_filter(explode(',', env('GROQ_MODELS', 'openai/gpt-oss-120b,openai/gpt-oss-20b,qwen/qwen3.8-27b'))),
        'whisper_models' => array_filter(explode(',', env('GROQ_WHISPER_MODELS', 'whisper-large-v3-turbo,whisper-large-v3'))),
    ],

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'models' => array_filter(explode(',', env('GEMINI_MODELS', 'gemini-3.6-flash,gemini-3.8-flash'))),
    ],

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'models' => array_filter(explode(',', env('OPENROUTER_MODELS', 'inclusionai/ling-3.0-flash-fin:free,nvidia/nemotron-3.5-lightning:free,meta-llama/llama-3.3-70b-instruct:free,deepseek/deepseek-r1:free'))),
    ],

    'mistral' => [
        'key' => env('MISTRAL_API_KEY'),
        'models' => array_filter(explode(',', env('MISTRAL_MODELS', 'mistral-small-latest,open-mistral-7b,mistral-large-latest,open-mixtral-8x7b'))),
    ],

    'upload_max_mb' => (int) env('UPLOAD_MAX_MB', 25),

];
