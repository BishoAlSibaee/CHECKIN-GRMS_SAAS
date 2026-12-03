<?php

use App\Http\Controllers\AdminAuth;
use App\Http\Controllers\AdminHotels;
use App\Http\Controllers\AdminHotelStaff;
use App\Http\Controllers\AdminOperators;
use App\Http\Controllers\AdminInstallers;
use Illuminate\Support\Facades\Route;

/*
| The administration dashboard: /api/admin/... It is for the operators of the platform, who see all the hotels, so it has no hotel in the request
| and no login token of a hotel: its own login (AdminAuth) and its own sessions (RequireOperator).
*/

Route::post('/login', [AdminAuth::class, 'login']);

Route::middleware('operator')->group(function () {
    Route::get('/me', [AdminAuth::class, 'me']);
    Route::post('/logout', [AdminAuth::class, 'logout']);
    Route::post('/password', [AdminAuth::class, 'changePassword']);
    Route::post('/2fa/setup', [AdminAuth::class, 'twoFactorSetup']);
    Route::post('/2fa/enable', [AdminAuth::class, 'twoFactorEnable']);
    Route::post('/2fa/disable', [AdminAuth::class, 'twoFactorDisable']);

    // the hotels
    Route::get('/summary', [AdminHotels::class, 'summary']);
    Route::get('/hotels', [AdminHotels::class, 'index']);
    Route::post('/hotels', [AdminHotels::class, 'store']);
    Route::get('/hotels/{id}', [AdminHotels::class, 'show'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/active', [AdminHotels::class, 'setActive'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/enrollment', [AdminHotels::class, 'newEnrollmentSecret'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/smart-account', [AdminHotels::class, 'createSmartAccount'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/integrations', [AdminHotels::class, 'setIntegrations'])->where('id', '[0-9]+');
    Route::get('/hotels/{id}/pms', [AdminHotels::class, 'pms'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/pms', [AdminHotels::class, 'setPms'])->where('id', '[0-9]+');
    Route::get('/hotels/{id}/checkin-runner', [AdminHotels::class, 'checkinRunner'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/checkin-runner', [AdminHotels::class, 'setCheckinRunner'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/pms/credentials', [AdminHotels::class, 'pmsCredentials'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/pms/check', [AdminHotels::class, 'pmsCheck'])->where('id', '[0-9]+');
    Route::get('/hotels/{id}/pms/rooms', [AdminHotels::class, 'pmsRooms'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/pms/rooms/link', [AdminHotels::class, 'pmsLinkRooms'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/pms/rooms/set', [AdminHotels::class, 'pmsSetRoomLink'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/guest-app', [AdminHotels::class, 'setGuestApp'])->where('id', '[0-9]+');

    // the administrators of a hotel (they log in to the reception)
    Route::get('/hotels/{id}/admins', [AdminHotelStaff::class, 'index'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/admins', [AdminHotelStaff::class, 'store'])->where('id', '[0-9]+');
    Route::post('/hotels/{id}/admins/{employeeId}/password', [AdminHotelStaff::class, 'resetPassword'])->where(['id' => '[0-9]+', 'employeeId' => '[0-9]+']);
    Route::post('/hotels/{id}/admins/{employeeId}/delete', [AdminHotelStaff::class, 'destroy'])->where(['id' => '[0-9]+', 'employeeId' => '[0-9]+']);

    // the operators of the dashboard
    Route::get('/operators', [AdminOperators::class, 'index']);
    Route::post('/operators', [AdminOperators::class, 'store']);
    Route::post('/operators/{id}/password', [AdminOperators::class, 'resetPassword'])->where('id', '[0-9]+');
    Route::post('/operators/{id}/active', [AdminOperators::class, 'setActive'])->where('id', '[0-9]+');
    Route::post('/operators/{id}/2fa/reset', [AdminOperators::class, 'resetTwoFactor'])->where('id', '[0-9]+');

    // the installers of the platform, the hotels each may enter, and what they did
    Route::get('/installers', [AdminInstallers::class, 'index']);
    Route::post('/installers', [AdminInstallers::class, 'store']);
    Route::post('/installers/{id}', [AdminInstallers::class, 'update'])->where('id', '[0-9]+');
    Route::post('/installers/{id}/active', [AdminInstallers::class, 'setActive'])->where('id', '[0-9]+');
    Route::post('/installers/{id}/password', [AdminInstallers::class, 'resetPassword'])->where('id', '[0-9]+');
    Route::post('/installers/{id}/2fa/reset', [AdminInstallers::class, 'resetTwoFactor'])->where('id', '[0-9]+');
    Route::post('/installers/{id}/hotels', [AdminInstallers::class, 'setHotels'])->where('id', '[0-9]+');
    Route::get('/installer-audit', [AdminInstallers::class, 'audit']);
});
