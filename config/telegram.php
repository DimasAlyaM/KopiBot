<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Your Telegram Bots
    |--------------------------------------------------------------------------
    */
    'bots' => [
        'kopibot' => [
            'token' => env('TELEGRAM_BOT_TOKEN'),
            'url' => env('TELEGRAM_BOT_URL'),
            'async_requests' => env('TELEGRAM_ASYNC_REQUESTS', false),
            'test_env' => env('TELEGRAM_TEST_ENV', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Bot Name
    |--------------------------------------------------------------------------
    */
    'default' => 'kopibot',

    /*
    |--------------------------------------------------------------------------
    | Telegram Bot SDK Settings
    |--------------------------------------------------------------------------
    */
    'bot_url' => env('TELEGRAM_BOT_URL', 'https://api.telegram.org/bot'),
    'async_requests' => env('TELEGRAM_ASYNC_REQUESTS', false),
    'test_env' => env('TELEGRAM_TEST_ENV', false),

    /*
    |--------------------------------------------------------------------------
    | Commands
    |--------------------------------------------------------------------------
    */
    'commands' => [
        \App\Telegram\Commands\KopiCommand::class,
        \App\Telegram\Commands\MauCommand::class,
        \App\Telegram\Commands\BerangkatCommand::class,
        \App\Telegram\Commands\BayarCommand::class,
        \App\Telegram\Commands\LunasCommand::class,
        \App\Telegram\Commands\HelpCommand::class,
    ],
];
