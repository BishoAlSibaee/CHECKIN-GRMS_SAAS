<?php

use Illuminate\Support\Facades\Route;

/*
| What a PMS sends to GRMS: /api/pms/v1/... (docs/pms-contract.md). Every request is signed with the credential of its hotel
| (VerifyPmsSignature) and the hotel is the one of the credential.
*/

// a signed call that does nothing: the PMS uses it to check its credential and its clock
Route::get('/ping', function (\Illuminate\Http\Request $request) {
    $credential = $request->attributes->get('pms_credential');
    return response()->json(['status' => 'ok', 'hotel' => ['slug' => \App\Support\Tenant::hotel()->slug], 'key_id' => $credential->key_id, 'time' => time()]);
});

// the events of a PMS (reservations, stays, rooms, guests)
Route::post('/events', [\App\Http\Controllers\PmsEvents::class, 'receive']);

// what GRMS has for a day, to compare with the PMS (section 7)
Route::get('/reconcile', [\App\Http\Controllers\PmsReview::class, 'reconcile']);
