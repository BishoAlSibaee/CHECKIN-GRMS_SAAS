<?php

namespace App\Services;

use App\Facades\Firebase;
use App\Models\Hotel;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Looks at the control devices of a hotel (ServerDevices in Firebase: the time of the last heartbeat, the last problem it wrote, whether the devices of the rooms are
 * connected) and pushes the installers of the hotel when one of them is in trouble for long enough, and when it is back to normal. The same trouble is pushed again
 * only after an hour.
 */
class ControllerWatch
{
    // how long a state must last before the installers are told (minutes)
    private const AFTER = ['stopped' => 0, 'problem' => 10, 'devices' => 15];
    private const SILENT_MIN = 5;
    private const REMIND_MIN = 60;

    /** @return int how many pushes were asked for */
    public function check(Hotel $hotel): int
    {
        return Tenant::runAs($hotel, function () use ($hotel) {
          $answer = Firebase::retry(2, 100)->get(app(FirebaseDatabase::class)->url().'/'.$hotel->firebase_prefix.'/ServerDevices.json');
          if (!$answer->successful()) {
            return 0;
          }
          $sent = 0;
          foreach ((array) $answer->json() as $name => $device) {
            if (!is_array($device) || (isset($device['status']) && (int) $device['status'] === 0)) {
              continue;
            }
            $sent += $this->checkOne($hotel, (string) $name, $device);
          }
          return $sent;
        });
    }

    private function checkOne(Hotel $hotel, string $name, array $device): int
    {
        $now = Carbon::now();
        $working = (int) ($device['working'] ?? 0);
        $silent = $working > 0 ? ($now->getTimestamp() * 1000 - $working) / 60000 : null;

        if ($silent === null || $silent > self::SILENT_MIN) {
          $state = 'stopped';
          $text = $silent === null ? 'has never reported' : 'sent no signal for '.round($silent).' minutes';
        }
        elseif (!empty($device['lastError']['message'])) {
          $state = 'problem';
          $text = 'has a problem: '.$device['lastError']['message'];
        }
        elseif (isset($device['listenersWorking']) && (int) $device['listenersWorking'] === 0) {
          $state = 'devices';
          $text = 'is running but the devices of the rooms are not connected';
        }
        else {
          $state = 'ok';
          $text = '';
        }

        $key = 'ctlwatch.'.$hotel->id.'.'.$name;
        $record = Cache::get($key, ['state' => 'ok', 'since' => $now->getTimestamp(), 'notified_at' => null, 'notified' => false]);
        if ($record['state'] !== $state) {
          $record['state'] = $state;
          $record['since'] = $now->getTimestamp();
        }

        $sent = 0;
        if ($state === 'ok') {
          if ($record['notified']) {
            $sent = $this->push($hotel, 'Control device '.$name, 'Back to normal');
            $record['notified'] = false;
            $record['notified_at'] = null;
          }
        }
        else {
          $minutes = ($now->getTimestamp() - $record['since']) / 60;
          $due = $record['notified_at'] === null || ($now->getTimestamp() - $record['notified_at']) / 60 >= self::REMIND_MIN;
          if ($minutes >= self::AFTER[$state] && $due) {
            $sent = $this->push($hotel, 'Control device '.$name.' ('.$hotel->slug.')', 'Control device '.$name.' '.$text);
            $record['notified'] = true;
            $record['notified_at'] = $now->getTimestamp();
          }
        }
        Cache::put($key, $record, 86400);
        return $sent;
    }

    private function push(Hotel $hotel, string $title, string $body): int
    {
        return app(ServiceNotifier::class)->announce(['Installer'], $title, $body);
    }
}
