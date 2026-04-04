<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Your Telegram Bots
    |--------------------------------------------------------------------------
    */
    'bots' => [
        'kopibot' => [
            'token' => env('8707567202:AAGvScwJ029zrTdsMtH9sVYolzH7tp1h66Q'),
            'url' => env('https://35e66b6d-87b9-443f-83e8-12b8b527271a-00-1b4c0jzayw9n.pike.replit.dev/'),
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
