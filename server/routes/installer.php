<?php

use App\Http\Controllers\InstallerPortal;
use Illuminate\Support\Facades\Route;

/*
| The installers of the platform: /api/installer/... Their own login (user name, password, authenticator app) and their own sessions (RequireInstaller); no hotel
| in the request until the installer enters one (then the token of that hotel is used on the routes of the hotel).
*/

Route::post('/login', [InstallerPortal::class, 'login']);

Route::middleware('installer')->group(function () {
    Route::get('/me', [InstallerPortal::class, 'me']);
    Route::post('/logout', [InstallerPortal::class, 'logout']);
    Route::post('/password', [InstallerPortal::class, 'changePassword']);
    Route::get('/hotels', [InstallerPortal::class, 'hotels']);
    Route::post('/enter', [InstallerPortal::class, 'enter']);
});
