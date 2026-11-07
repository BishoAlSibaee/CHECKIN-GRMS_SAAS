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

    'firebase' => [
        // the Realtime Database of this installation, no default on purpose: nothing is written until it is set
        'database_url' => env('FIREBASE_DATABASE_URL'),
        'credentials_file' => env('FIREBASE_CREDENTIALS_FILE'),
    ],

    // the account of the whole installation, a hotel can have its own (see hotel_integrations)
    'sms' => [
        'url' => env('SMS_URL', 'https://api.taqnyat.sa/v1/messages'),
        'token' => env('SMS_TOKEN'),
        // a test copy sets this: no text is sent by any account (not even the account of a hotel), the text is written in the log
        'log_only' => env('SMS_LOG_ONLY', false),
        'sender' => env('SMS_SENDER', 'RATCO'),
        // how the number of the guest is sent: international 966512345678 (what Taqnyat asks for) or local 0512345678
        'number_format' => env('SMS_NUMBER_FORMAT', 'international'),
        'template' => env('SMS_TEMPLATE', 'Welcome to {hotel} your password is {password}'),
    ],

    'tuya' => [
        'base_url' => env('TUYA_BASE_URL', 'https://openapi.tuyaeu.com'),
        // the schema of the app of the Tuya project that our Android apps are built with (Tuya platform > the app > its details): the accounts of the hotels are made in it
        'app_schema' => env('TUYA_APP_SCHEMA'),
        // the country code of the accounts (the apps log in with this code)
        'country_code' => env('TUYA_COUNTRY_CODE', '966'),
        'client_id' => env('TUYA_CLIENT_ID'),
        'client_secret' => env('TUYA_CLIENT_SECRET'),
    ],

    'authentica' => [
        'url' => env('AUTHENTICA_URL', 'https://api.authentica.sa/api/v2/send-otp'),
        'key' => env('AUTHENTICA_API_KEY'),
        'fallback_email' => env('AUTHENTICA_FALLBACK_EMAIL'),
    ],

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

];
