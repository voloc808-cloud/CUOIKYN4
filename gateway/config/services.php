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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'pims' => [
        'auth_url' => env('SERVICE_AUTH_URL', 'http://auth-service:8000'),
        'catalog_url' => env('SERVICE_CATALOG_URL', 'http://catalog-service:8000'),
        'inventory_url' => env('SERVICE_INVENTORY_URL', 'http://inventory-service:8000'),
        'prescription_url' => env('SERVICE_PRESCRIPTION_URL', 'http://prescription-service:8000'),
        'report_url' => env('SERVICE_REPORT_URL', 'http://report-service:8000'),
        'payment_bank_id' => env('PAYMENT_BANK_ID', ''),
        'payment_account_no' => env('PAYMENT_ACCOUNT_NO', ''),
        'payment_account_name' => env('PAYMENT_ACCOUNT_NAME', ''),
        'prescription_url' => env('SERVICE_PRESCRIPTION_URL', 'http://prescription-service:8000'),
    ],

    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        'chat_model' => env('OLLAMA_CHAT_MODEL', 'gemma4:e2b'),
        'embedding_model' => env('OLLAMA_EMBEDDING_MODEL', 'embeddinggemma:300m'),
        'knowledge_path' => env('PIMS_KNOWLEDGE_PATH', base_path('../docs/ai-knowledge-base')),
    ],

];
