<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login tokens
    |--------------------------------------------------------------------------
    |
    | The tokens the apps get when they log in (Laravel Sanctum). A token belongs to
    | one hotel and is refused in any other.
    |
    */

    // hours a staff token lives, it is renewed while it is used
    'staff_hours' => env('TOKEN_STAFF_HOURS', 12),

    // devices a staff member can be logged in on at the same time, the oldest is logged out
    'max_per_user' => env('TOKEN_MAX_PER_USER', 5),

    // renew the end date when the token is used
    'slide' => true,

    // the last use of a token is saved at most this often (minutes)
    'touch_minutes' => 5,

    // A control device pairs and renews its tokens like a room tablet (see above): days of the token it works with
    // and of its refresh token. A new pair by hand: php artisan device:token (the old ones stop working)
    'device_access_days' => env('TOKEN_DEVICE_ACCESS_DAYS', 7),
    'device_refresh_days' => env('TOKEN_DEVICE_REFRESH_DAYS', 180),

    // A room tablet pairs once with the enrollment secret of its hotel and gets two tokens: the one it works with
    // (days) and a refresh token (days) it swaps for a new pair, so nobody has to touch the tablet again. The refresh
    // token is replaced on every use; the one that was used still works this many minutes (the answer may be lost).
    'room_access_days' => env('TOKEN_ROOM_ACCESS_DAYS', 7),
    'room_refresh_days' => env('TOKEN_ROOM_REFRESH_DAYS', 180),
    'refresh_grace_minutes' => 10,

    // The token of a guest ends when the stay ends (as extended, checked on every request). This is only the longest
    // it can exist: the tokens older than that are removed by tokens:prune.
    'guest_max_days' => env('TOKEN_GUEST_MAX_DAYS', 90),

    // wrong codes in a row for one mobile before the guest login is locked, and for how long
    'guest_login_attempts' => 5,
    'guest_login_lock_minutes' => 15,

    // Requests a minute (the limit `throttle:api` of every route). A caller with a token is counted by token, so
    // twenty orders at the same second from one control device are fine; a caller without a token by its address.
    // Refused requests (no good token) are counted per address, and from `failures_per_minute` on they get 429.
    'limits' => [
        'per_token' => env('API_LIMIT_PER_TOKEN', 600),
        'per_address' => env('API_LIMIT_PER_ADDRESS', 120),
        'failures_per_minute' => env('API_LIMIT_FAILURES', 60),
    ],

    /*
    | What a route that needs a token (middleware token:<kind>) does with a request that has no good token:
    |   off      nothing is checked
    |   monitor  the request goes through and the refusal is written to storage/logs/token-audit*.log
    |   enforce  the request is refused
    | Start with monitor, look at the log until no caller you know is listed, then enforce.
    */
    'modes' => [
        'staff' => env('TOKEN_MODE_STAFF', 'enforce'),
        'device' => env('TOKEN_MODE_DEVICE', 'monitor'),
        'room' => env('TOKEN_MODE_ROOM', 'monitor'),
        'guest' => env('TOKEN_MODE_GUEST', 'monitor'),
        'facility' => env('TOKEN_MODE_FACILITY', 'monitor'),
    ],

];
