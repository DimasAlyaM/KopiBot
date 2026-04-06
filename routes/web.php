<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Load Telegram webhook routes
require __DIR__.'/telegram.php';
