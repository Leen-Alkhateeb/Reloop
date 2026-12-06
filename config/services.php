<?php

return [
    'ai' => [
        'provider' => env('IMAGE_AI_PROVIDER', in_array(env('AI_PROVIDER', 'gemini'), ['gemini', 'huggingface'], true)
            ? env('AI_PROVIDER', 'gemini')
            : 'gemini'),
        'enabled' => env('AI_ENABLED', true),
    ],
    'chat' => [
        'provider' => env('AI_PROVIDER', 'gemini'),
        'keys' => [
            'gemini' => env('GEMINI_API_KEY'),
            'claude' => env('ANTHROPIC_API_KEY'),
            'openai' => env('OPENAI_API_KEY'),
        ],
        'models' => [
            'gemini' => env('GEMINI_CHAT_MODEL', 'gemini-2.0-flash'),
            'claude' => env('ANTHROPIC_MODEL', 'claude-3-5-haiku-latest'),
            'openai' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'timeout' => env('CHAT_TIMEOUT', 45),
    ],
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'timeout' => env('GEMINI_TIMEOUT', 60),
    ],
    'huggingface' => [
        'token' => env('HF_TOKEN'),
        'model' => env('HF_MODEL', 'Qwen/Qwen2.5-VL-7B-Instruct'),
        'endpoint' => env('HF_ENDPOINT', 'https://router.huggingface.co/v1/chat/completions'),
        'timeout' => env('HF_TIMEOUT', 60),
    ],
    'payment' => [
        'provider' => env('PAYMENT_PROVIDER'),
        'secret' => env('PAYMENT_SECRET'),
        'public_key' => env('PAYMENT_PUBLIC_KEY'),
    ],
    'admin_email' => env('ADMIN_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
