<?php

return [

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

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'nvidia/nemotron-3-super-120b-a12b:free'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'owner_id' => env('TELEGRAM_DEVELOPER_USER_ID'),
    ],

    'lm_studio' => [
        'endpoint' => env('LM_STUDIO_ENDPOINT', 'http://127.0.0.1:1234/v1'),
        'model' => env('LM_STUDIO_MODEL', ''),
        'key' => env('LM_STUDIO_API_KEY'),
    ],

    'ollama' => [
        'endpoint' => env('OLLAMA_ENDPOINT', 'http://127.0.0.1:11434/v1'),
        'model' => env('OLLAMA_MODEL', ''),
        'key' => env('OLLAMA_API_KEY'),
    ],

    'llama_cpp' => [
        'endpoint' => env('LLAMA_CPP_ENDPOINT', 'http://127.0.0.1:8080/v1'),
        'model' => env('LLAMA_CPP_MODEL', ''),
        'key' => env('LLAMA_CPP_API_KEY'),
    ],

];
