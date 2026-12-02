<?php

namespace App\Services\Pms;

use App\Jobs\SendPmsEvents;
use App\Models\PmsOutbox;
use App\Models\PmsRoomMap;
use App\Models\PmsSetting;
use App\Models\Room;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Puts the events GRMS sends to the PMS in the outbox (docs/pms-contract.md, sections 4, 6 and 8). Nothing is sent from here: PmsSender does it.
 * The mode of the flow decides: off keeps nothing, shadow keeps the event and never sends it, live keeps it and sends it.
 */
class PmsOutboxService
{
    // the status of a room as the contract names it (an occupied room is not a state of housekeeping)
    const HOUSEKEEPING = [1 => 'clean', 3 => 'dirty', 4 => 'out_of_order'];

    // a room of GRMS changed its status: the PMS is told how the room is (when it knows the room)
    public function roomStatusChanged(Room $room): void
    {
        if (!Tenant::check() || PmsContext::isApplyingInbound() || !isset(self::HOUSEKEEPING[(int) $room->roomStatus])) {
          return;
        }
        $code = PmsRoomMap::where('room_id', $room->id)->value('code');
        if ($code === null) {
          return;
        }
        $this->housekeepingEvent($room, (string) $code);
    }

    /**
     * After a link starts or comes back (a first synchronisation, a protocol that returns to v1 after an outage): tells the PMS how every linked room is now,
     * one event each (docs/pms-contract.md, section 8b). An occupied room is not a state of housekeeping and is not sent (the stays tell the PMS about it).
     * With $dry nothing is sent. @return array ['flow' => the mode of the housekeeping flow, 'sent' => n, 'occupied_skipped' => n, 'unlinked' => n]
     */
    public function replayRoomStates(bool $dry): array
    {
        $report = ['flow' => PmsSetting::current()->mode('housekeeping'), 'sent' => 0, 'occupied_skipped' => 0, 'unlinked' => Room::count() - PmsRoomMap::count()];
        foreach (PmsRoomMap::get(['code', 'room_id']) as $row) {
          $room = Room::find($row->room_id);
          if ($room === null) {
            continue;
          }
          if (!isset(self::HOUSEKEEPING[(int) $room->roomStatus])) {
            $report['occupied_skipped']++;
            continue;
          }
          // a room counts as sent when the flow is on; in a dry run when it would be
          if ($report['flow'] === 'off') {
            continue;
          }
          if ($dry || $this->housekeepingEvent($room, (string) $row->code) !== null) {
            $report['sent']++;
          }
        }
        return $report;
    }

    private function housekeepingEvent(Room $room, string $code): ?PmsOutbox
    {
        return $this->event('room.housekeeping_status_changed', 'housekeeping', 'room', $code, [
          'room' => ['code' => $code],
          'status' => self::HOUSEKEEPING[(int) $room->roomStatus],
          'changed_at' => $this->iso(now()),
        ]);
    }

    /**
     * @param string $flow the flow of the contract that switches this event on (housekeeping, charges)
     */
    public function event(string $type, string $flow, string $entityType, string $entityId, array $data): ?PmsOutbox
    {
        $setting = PmsSetting::current();
        $mode = $setting->mode($flow);
        if ($mode === 'off') {
          return null;
        }

        // a version that only grows for each room: the time in milliseconds, or one more than the last
        $last = (int) PmsOutbox::where('entity_type', $entityType)->where('entity_id', $entityId)->max('version');
        $version = max((int) (microtime(true) * 1000), $last + 1);

        // a newer state of the same room replaces the older one that still waits (the event carries the whole state)
        PmsOutbox::where('entity_type', $entityType)->where('entity_id', $entityId)->where('type', $type)->where('status', 'pending')->where('attempts', 0)
          ->update(['status' => 'superseded']);

        $id = (string) Str::uuid();
        $row = PmsOutbox::create([
          'event_id' => $id, 'type' => $type, 'entity_type' => $entityType, 'entity_id' => $entityId, 'version' => $version,
          'payload' => json_encode([
            'id' => $id, 'type' => $type, 'version' => $version, 'occurred_at' => $this->iso(now()),
            'hotel' => ['pms_id' => (string) $setting->pms_hotel_id], 'data' => $data,
          ]),
          'status' => $mode === 'shadow' ? 'shadow' : 'pending',
          'next_attempt_at' => $mode === 'shadow' ? null : now(),
        ]);
        if ($mode === 'live') {
          SendPmsEvents::dispatch()->afterCommit();
        }
        return $row;
    }

    // the moment with the offset of the time zone of the hotel
    public function iso(Carbon $moment): string
    {
        $zone = optional(Tenant::hotel())->timezone ?: config('app.timezone');
        return $moment->copy()->setTimezone($zone)->toIso8601String();
    }
}
