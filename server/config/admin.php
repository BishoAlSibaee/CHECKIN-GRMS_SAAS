<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The administration dashboard (operators)
    |--------------------------------------------------------------------------
    */

    // hours a session of an operator lasts after its last use
    'session_hours' => env('ADMIN_SESSION_HOURS', 12),

    // wrong passwords or codes in a row for the same email (and for the same address) before the login is locked, and for how long (minutes)
    'login_attempts' => env('ADMIN_LOGIN_ATTEMPTS', 5),
    'login_lock_minutes' => env('ADMIN_LOGIN_LOCK_MINUTES', 15),

    // requests a minute for one address
    'per_address' => env('ADMIN_PER_ADDRESS', 120),

    // the name an authenticator app shows
    'issuer' => env('ADMIN_ISSUER', 'GRMS'),

];
