<?php

return [

    /*
    |--------------------------------------------------------------------------
    | The installers of the platform
    |--------------------------------------------------------------------------
    */

    // hours a session of an installer lasts after its last use
    'session_hours' => env('INSTALLER_SESSION_HOURS', 8),

    // wrong passwords or codes in a row for the same user name (and for the same address) before the login is locked, and for how long (minutes)
    'login_attempts' => env('INSTALLER_LOGIN_ATTEMPTS', 5),
    'login_lock_minutes' => env('INSTALLER_LOGIN_LOCK_MINUTES', 15),

    // requests a minute for one address
    'per_address' => env('INSTALLER_PER_ADDRESS', 120),

    // the name an authenticator app shows
    'issuer' => env('INSTALLER_ISSUER', 'GRMS Installer'),

    // hours the token of the hotel lasts (an installer enters a hotel with it)
    'hotel_token_hours' => env('INSTALLER_HOTEL_TOKEN_HOURS', 8),

];
