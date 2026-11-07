<?php

namespace App\Services;

use App\Exceptions\TransientFailure;
use App\Facades\Firebase;
use App\Jobs\SendPush;
use App\Models\Room;
use App\Support\Tenant;

/**
 * Pushes to the staff of a hotel about the orders of a room. The staff and their phones are in the node
 * <prefix>/ServiceUsers of Firebase. The "Service" department gets every order, a department only its own.
 */
class ServiceNotifier
{
    /**
     * Makes a SendPush job for each phone to notify.
     *
     * @return int how many phones will be notified
     */
    public function notify(string $order, Room $room, bool $cancelled = false): int
    {
        $count = 0;
        foreach ($this->staff() as $member) {
          if (!is_array($member) || !isset($member['department'], $member['token'])) {
            continue;
          }
          // a record that only holds "logedin" is a login that never had a phone
          if (count($member) <= 5) {
            continue;
          }
          // a phone that logged out (token empty or 0) has nobody to push to
          $phone = trim(str_replace('"', '', (string) $member['token']));
          if ($phone === '' || $phone === '0') {
            continue;
          }
          $everything = $member['department'] == 'Service';
          if (!$everything && $member['department'] != $order) {
            continue;
          }
          $token = str_replace('"', '', (string) $member['token']);
          if ($cancelled) {
            SendPush::dispatch($token, [
              'message' => $order.' order cancelled from room '.$room->RoomNumber,
              'title' => $room->RoomNumber.' '.$order.' cancelled',
              'RoomNumber' => $room->RoomNumber,
            ]);
          }
          else {
            SendPush::dispatch($token, [], [
              'title' => $room->RoomNumber.' '.$order,
              // the wording the staff app has always received
              'body' => $everything ? 'New '.$order.' order from room '.$room->RoomNumber : 'New '.$order.' Order From Room '.$room->RoomNumber,
            ]);
          }
          $count++;
        }
        return $count;
    }

    /**
     * Pushes a text of the system (not an order of a room) to the staff of some departments.
     *
     * @return int how many phones will be notified
     */
    public function announce(array $departments, string $title, string $body): int
    {
        $count = 0;
        foreach ($this->staff() as $member) {
          if (!is_array($member) || !isset($member['department'], $member['token']) || count($member) <= 5) {
            continue;
          }
          if (!in_array($member['department'], $departments, true)) {
            continue;
          }
          SendPush::dispatch(str_replace('"', '', (string) $member['token']), [], ['title' => $title, 'body' => $body]);
          $count++;
        }
        return $count;
    }

    private function staff(): array
    {
        $url = app(FirebaseDatabase::class)->url().'/'.Tenant::hotel()->firebase_prefix.'/ServiceUsers.json';
        $response = Firebase::retry(3, 100)->get($url);
        if (!$response->successful()) {
          throw new TransientFailure('Firebase did not answer for the staff list: HTTP '.$response->status());
        }
        return (array) $response->json();
    }
}
