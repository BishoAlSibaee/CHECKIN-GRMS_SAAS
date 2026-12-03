<?php

namespace App\Services\Pms;

use App\Models\PmsRevenueCode;
use App\Models\PmsRoomMap;
use App\Models\PmsSuiteMap;
use App\Models\Suite;
use App\Models\PmsSetting;
use App\Models\Room;
use Illuminate\Support\Str;

/**
 * The first synchronisation of a hotel whose PMS already works (docs/pms-contract.md, section 8b). It can be run again at any time:
 *   1. the rooms: a room of the PMS whose number is the number of a room of GRMS is linked by itself, the others are listed for the manager;
 *   2. the reservations: the guests in the house arrive as a creation and a check in (no code is sent to them unless asked), the next days as upcoming;
 *   3. the revenue codes are kept for the accountant who links the items of the menus;
 *   4. GRMS tells the PMS how each linked room is now (housekeeping), so a room the PMS knows differently catches up (also after an outage, run again).
 * While the reservations of the hotel are not live, or with $dry, it only makes the report and changes nothing.
 */
class PmsSync
{
    public function run(bool $dry, int $days, bool $sendCodes, ?PmsClient $client = null): array
    {
        $client = $client ?: app(PmsClient::class);
        $setting = PmsSetting::current();
        $asked = $dry;
        $dry = $dry || $setting->mode('reservations') !== 'live';

        $report = [
          'dry' => $dry,
          'rooms' => ['linked' => 0, 'already' => 0, 'unmapped' => []],
          'reservations' => ['total' => 0, 'accepted' => 0, 'stale' => 0, 'rejected' => []],
          'suites' => ['linked' => 0, 'already' => 0, 'problems' => []],
          'revenue_codes' => 0,
        ];
        $run = (string) Str::uuid();
        $cursor = null;
        do {
          $page = $client->get('snapshot', array_filter(['cursor' => $cursor, 'days' => $days], function ($v) { return $v !== null; }));
          $this->rooms((array) ($page['rooms'] ?? []), $dry, $report);
          $this->suites((array) ($page['suites'] ?? []), $dry, $report);
          $this->revenueCodes((array) ($page['revenue_codes'] ?? []), $dry, $report);
          $this->reservations((array) ($page['reservations'] ?? []), $setting, $run, $sendCodes, $report);
          $cursor = $page['next_cursor'] ?? null;
        } while ($cursor);
        // the rooms are linked by now: the state of each goes to the PMS (the mode of the housekeeping flow decides if it is sent, kept or nothing)
        $report['room_states'] = app(PmsOutboxService::class)->replayRoomStates($asked);
        return $report;
    }

    /**
     * Only the links of the rooms, in any mode of the flows (run() changes nothing before the reservations are live): every room of the PMS whose
     * code matches the number of a GRMS room is linked to it. Nothing else is brought in or sent.
     *
     * @return array ['linked' => int, 'already' => int, 'unmapped' => string[] (the codes that match no free room)]
     */
    public function linkRooms(?PmsClient $client = null): array
    {
        $client = $client ?: app(PmsClient::class);
        $report = ['rooms' => ['linked' => 0, 'already' => 0, 'unmapped' => []]];
        $cursor = null;
        do {
          $page = $client->get('snapshot', array_filter(['cursor' => $cursor, 'days' => 0], function ($v) { return $v !== null; }));
          $this->rooms((array) ($page['rooms'] ?? []), false, $report);
          $cursor = $page['next_cursor'] ?? null;
        } while ($cursor);
        return $report['rooms'];
    }

    private function rooms(array $rooms, bool $dry, array &$report): void
    {
        foreach ($rooms as $r) {
          $code = (string) ($r['code'] ?? '');
          if ($code === '') {
            continue;
          }
          if (PmsRoomMap::where('code', $code)->exists()) {
            $report['rooms']['already']++;
            continue;
          }
          $room = isset($r['number']) ? Room::where('RoomNumber', (int) $r['number'])->first() : null;
          if ($room === null || PmsRoomMap::where('room_id', $room->id)->exists()) {
            $report['rooms']['unmapped'][] = $code;
            continue;
          }
          if (!$dry) {
            PmsRoomMap::create(['code' => $code, 'room_id' => $room->id]);
          }
          $report['rooms']['linked']++;
        }
    }

    // each suite of the PMS is linked to the suite of GRMS with the same number, when the member rooms are the same
    private function suites(array $suites, bool $dry, array &$report): void
    {
        foreach ($suites as $s) {
          $code = (string) ($s['id'] ?? '');
          $number = (string) ($s['number'] ?? '');
          if ($code === '') {
            continue;
          }
          if (PmsSuiteMap::where('code', $code)->exists()) {
            $report['suites']['already']++;
            continue;
          }
          $suite = Suite::where('SuiteNumber', $number)->first();
          if ($suite === null) {
            $report['suites']['problems'][] = 'suite '.$number.' (PMS id '.$code.'): GRMS has no suite with this number';
            continue;
          }
          // the member rooms: the codes of the PMS, through the map of the rooms (or the room number when the map is not made yet, in a dry run)
          $theirs = [];
          foreach ((array) ($s['rooms'] ?? []) as $roomCode) {
            $room = PmsRoomMap::roomFor((string) $roomCode) ?: Room::where('RoomNumber', (int) $roomCode)->first();
            $theirs[] = $room ? (int) $room->id : 0;
          }
          $ours = Room::where('SuiteId', $suite->id)->pluck('id')->map(function ($id) { return (int) $id; })->all();
          sort($theirs);
          sort($ours);
          if ($theirs !== $ours) {
            $report['suites']['problems'][] = 'suite '.$number.': the rooms of the PMS ('.implode(',', (array) ($s['rooms'] ?? [])).') are not the rooms of the suite in GRMS';
            continue;
          }
          if (PmsSuiteMap::where('suite_id', $suite->id)->exists()) {
            $report['suites']['problems'][] = 'suite '.$number.' is already linked to another suite of the PMS';
            continue;
          }
          if (!$dry) {
            PmsSuiteMap::create(['code' => $code, 'suite_id' => $suite->id]);
          }
          $report['suites']['linked']++;
        }
    }

    private function revenueCodes(array $codes, bool $dry, array &$report): void
    {
        foreach ($codes as $c) {
          $code = (string) ($c['code'] ?? '');
          if ($code === '') {
            continue;
          }
          if (!$dry) {
            PmsRevenueCode::updateOrCreate(['code' => $code], ['name' => $c['name'] ?? null]);
          }
          $report['revenue_codes']++;
        }
    }

    // each reservation goes through the same inbox as an event of the PMS (marked sync: its version may be the one the PMS already has)
    private function reservations(array $reservations, PmsSetting $setting, string $run, bool $sendCodes, array &$report): void
    {
        $inbox = app(PmsInbox::class);
        foreach ($reservations as $r) {
          $report['reservations']['total']++;
          $version = (int) ($r['version'] ?? 0);
          $events = [$this->event($run, $setting, 'reservation.created', $version, $r, ['reservation' => $r], $sendCodes)];
          if (!empty($r['in_house'])) {
            $events[] = $this->event($run, $setting, 'stay.checked_in', $version, $r, ['reservation' => ['id' => (string) $r['id']]], $sendCodes);
          }
          foreach ($inbox->receive($events, $setting) as $result) {
            $status = $result['status'];
            if ($status === 'accepted') {
              $report['reservations']['accepted']++;
            } elseif ($status === 'stale') {
              $report['reservations']['stale']++;
            } elseif ($status !== 'duplicate') {
              $reason = $result['reason'] ?? 'rejected';
              $report['reservations']['rejected'][$reason] = ($report['reservations']['rejected'][$reason] ?? 0) + 1;
            }
          }
        }
    }

    private function event(string $run, PmsSetting $setting, string $type, int $version, array $r, array $data, bool $sendCodes): array
    {
        return [
          'id' => 'sync-'.$run.'-'.$r['id'].'-'.$type, 'type' => $type, 'version' => $version,
          'occurred_at' => now()->toIso8601String(), 'hotel' => ['pms_id' => (string) $setting->pms_hotel_id],
          'data' => $data + ['sync' => true, 'send_codes' => $sendCodes, 'in_house' => !empty($r['in_house'])],
        ];
    }
}
