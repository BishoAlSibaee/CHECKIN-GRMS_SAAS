<?php

namespace App\Services;

use App\Exceptions\TransientFailure;
use App\Facades\Firebase;
use App\Models\Room;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;

/**
 * Where a room is in the Firebase node of its hotel, and what the tablet of the room saved there.
 */
class RoomFirebase
{
    // <prefix>/Rooms/B<building>/F<floor>/R<room>
    public function path(Room $room): string
    {
        return Tenant::hotel()->firebase_prefix.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber;
    }

    // the push token of the tablet of the room, empty when none registered. Two jobs for the same
    // reservation ask for it, so a token that was found is kept for a minute (an empty answer is not kept,
    // a tablet that has just registered must be found).
    public function token(Room $room): string
    {
        $key = 'room-token:'.Tenant::id().':'.$room->id;
        $cached = Cache::get($key);
        if ($cached) {
          return $cached;
        }

        $url = app(FirebaseDatabase::class)->url().'/'.$this->path($room).'/token.json';
        $response = Firebase::retry(3, 100)->get($url);
        if (!$response->successful()) {
          throw new TransientFailure('Firebase did not answer for the token of room '.$room->RoomNumber.': HTTP '.$response->status());
        }
        $token = $response->json();
        $token = is_string($token) ? trim($token) : '';
        if ($token !== '') {
          Cache::put($key, $token, 60);
        }
        return $token;
    }
}
