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

    // Legătura cu panoul VITIM AI (monitorizare și remedieri SEO). Fără cod, conectorul nu face nimic.
    // Nu se trimit spre panou cereri, programări sau alte date ale pacienților.
    'vitim' => [
        'code' => env('VITIM_CONNECTION_CODE'),
        'remote_fixes' => env('VITIM_REMOTE_FIXES', true),
        // căi publice pe care HTML-ul nu se atinge niciodată (pe lângă /panou și paginile „noindex”)
        'except' => ['p', 'p/*', 'tableta', 'tableta/*', 'feedback/*', 'autentificare', 'autentificare/*', 'asociere', 'asteptare', 'cerere',
            'programare-online', 'parola-uitata', 'resetare-parola/*', 'multumim', 'reconfirmare'],
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
