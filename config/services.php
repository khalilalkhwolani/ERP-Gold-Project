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

    'gold_prediction' => [
        'api_url' => env('GOLD_PREDICTION_API_URL', 'http://127.0.0.1:5000'),
        'timeout' => env('GOLD_PREDICTION_TIMEOUT', 30),
        'auto_update_interval' => env('GOLD_PREDICTION_AUTO_UPDATE', 60), // minutes
    ],

    'exchange_rates' => [
        'api_url' => env('EXCHANGE_RATES_API_URL', 'https://api.exchangerate-api.com/v4/latest/USD'),
        'timeout' => env('EXCHANGE_RATES_TIMEOUT', 10),
    ],

];
