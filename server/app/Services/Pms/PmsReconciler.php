<?php

namespace App\Services\Pms;

use App\Models\Booking;
use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsRoomMap;
use App\Models\Room;
use App\Support\Tenant;
use Carbon\Carbon;

/**
 * The comparison of the two systems (docs/pms-contract.md, section 7): the reservations in house on a day and the charges posted that day.
 * Both sides give the same lists (GET .../reconcile?date=); the differences are written for review and nothing is corrected by itself.
 */
class PmsReconciler
{
    // the status of a room of GRMS as the contract names it (section 7): occupied wins over the housekeeping states
    const ROOM_STATES = [1 => 'clean', 2 => 'occupied', 3 => 'dirty', 4 => 'out_of_order'];

    // what GRMS has for the day (this is also the answer of GET /api/pms/v1/reconcile)
    public function ours(string $day): array
    {
        $date = Carbon::parse($day)->startOfDay();
        $reservations = [];
        foreach (Booking::where('source', 'pms')->whereIn('Status', [Booking::ACTIVE, Booking::UPCOMING])->get() as $booking) {
          $start = Carbon::parse(substr((string) $booking->StartDate, 0, 10));
          $end = Carbon::parse(substr((string) $booking->EndDate, 0, 10));
          if ($start->gt($date) || !$end->gt($date)) {
            continue;
          }
          $reservations[] = [
            'id' => (string) $booking->external_id,
            'check_in_date' => $start->toDateString(),
            'check_out_date' => $end->toDateString(),
            'rooms' => $this->codes($booking),
          ];
        }

        $charges = [];
        $bookings = Booking::where('source', 'pms')->pluck('external_id', 'id');
        foreach (PmsCharge::whereIn('status', ['posted', 'void_pending'])->whereDate('posted_at', $date->toDateString())->get() as $charge) {
          $body = json_decode($charge->payload, true);
          $charges[] = ['charge_id' => $charge->charge_id, 'reservation_id' => (string) ($bookings[$charge->booking_id] ?? ''), 'total' => $body['total']];
        }
        $answer = ['date' => $date->toDateString(), 'reservations' => $reservations, 'charges' => $charges];
        // the state of the rooms is momentary: it is given (and compared) only for today of the hotel
        $zone = optional(Tenant::hotel())->timezone ?: config('app.timezone');
        if ($date->toDateString() === Carbon::now($zone)->toDateString()) {
          $answer['rooms'] = $this->roomStates();
        }
        return $answer;
    }

    // the rooms the PMS knows (pms_room_map) and how each is now
    private function roomStates(): array
    {
        $map = PmsRoomMap::get(['code', 'room_id']);
        $status = Room::whereIn('id', $map->pluck('room_id'))->pluck('roomStatus', 'id');
        $rooms = [];
        foreach ($map as $row) {
          $state = self::ROOM_STATES[(int) ($status[$row->room_id] ?? 0)] ?? null;
          if ($state !== null) {
            $rooms[] = ['code' => (string) $row->code, 'status' => $state];
          }
        }
        usort($rooms, function ($a, $b) { return strcmp($a['code'], $b['code']); });
        return $rooms;
    }

    /**
     * Compares with what the PMS says and writes the differences. Returns how many were found.
     */
    public function compare(string $day, array $theirs): int
    {
        $ours = $this->ours($day);
        $found = [];

        $mine = collect($ours['reservations'])->keyBy('id');
        $other = collect($theirs['reservations'] ?? [])->keyBy('id');
        foreach ($other as $id => $r) {
          if (!$mine->has($id)) {
            $found[] = ['reservation_missing_in_grms', (string) $id, 'The PMS has the reservation, GRMS does not.'];
            continue;
          }
          $m = $mine[$id];
          if (($r['check_in_date'] ?? null) !== $m['check_in_date'] || ($r['check_out_date'] ?? null) !== $m['check_out_date']) {
            $found[] = ['dates_differ', (string) $id, 'PMS '.($r['check_in_date'] ?? '?').' to '.($r['check_out_date'] ?? '?').', GRMS '.$m['check_in_date'].' to '.$m['check_out_date']];
          }
          $a = array_map('strval', (array) ($r['rooms'] ?? []));
          $b = $m['rooms'];
          sort($a);
          sort($b);
          if ($a !== $b) {
            $found[] = ['rooms_differ', (string) $id, 'PMS rooms '.implode(',', $a).', GRMS rooms '.implode(',', $b)];
          }
        }
        foreach ($mine as $id => $m) {
          if (!$other->has($id)) {
            $found[] = ['reservation_missing_in_pms', (string) $id, 'GRMS has the reservation, the PMS does not.'];
          }
        }

        $ourCharges = collect($ours['charges'])->keyBy('charge_id');
        $theirCharges = collect($theirs['charges'] ?? [])->keyBy('charge_id');
        foreach ($theirCharges as $id => $c) {
          if (!$ourCharges->has($id)) {
            $found[] = ['charge_missing_in_grms', (string) $id, 'The PMS has a charge GRMS did not send.'];
          } elseif ((int) ($c['total']['amount'] ?? -1) !== (int) $ourCharges[$id]['total']['amount']) {
            $found[] = ['amount_differs', (string) $id, 'PMS '.($c['total']['amount'] ?? '?').', GRMS '.$ourCharges[$id]['total']['amount']];
          }
        }
        foreach ($ourCharges as $id => $c) {
          if (!$theirCharges->has($id)) {
            $found[] = ['charge_missing_in_pms', (string) $id, 'GRMS sent the charge, the PMS does not have it.'];
          }
        }

        // the state of the rooms, when both sides give it (the PMS that sends no `rooms` is not compared; `inspected` is `clean` for GRMS)
        if (isset($ours['rooms']) && is_array($theirs['rooms'] ?? null)) {
          $mineRooms = collect($ours['rooms'])->keyBy('code');
          $theirRooms = collect($theirs['rooms'])->keyBy(function ($r) { return (string) ($r['code'] ?? ''); });
          foreach ($theirRooms as $code => $r) {
            if (!$mineRooms->has($code)) {
              $found[] = ['room_missing_in_grms', (string) $code, 'The PMS lists the room, GRMS has no room linked to this code.'];
              continue;
            }
            $theirState = ($r['status'] ?? '?') === 'inspected' ? 'clean' : ($r['status'] ?? '?');
            if ($theirState !== $mineRooms[$code]['status']) {
              $found[] = ['room_status_differs', (string) $code, 'PMS '.$theirState.', GRMS '.$mineRooms[$code]['status']];
            }
          }
          foreach ($mineRooms as $code => $r) {
            if (!$theirRooms->has($code)) {
              $found[] = ['room_missing_in_pms', (string) $code, 'GRMS lists the room, the PMS does not.'];
            }
          }
        }

        // what was found is written; a difference of this day that is not there any more is marked as solved
        $keys = [];
        foreach ($found as [$kind, $reference, $detail]) {
          $keys[] = $kind.'|'.$reference;
          PmsDifference::updateOrCreate(['day' => $day, 'kind' => $kind, 'reference' => $reference], ['detail' => $detail, 'resolved' => false]);
        }
        foreach (PmsDifference::where('day', $day)->where('resolved', false)->get() as $old) {
          if (!in_array($old->kind.'|'.$old->reference, $keys, true)) {
            $old->update(['resolved' => true]);
          }
        }
        return count($found);
    }

    // the codes of the rooms of a booking at the PMS
    private function codes(Booking $booking): array
    {
        $codes = [];
        foreach ($booking->intendedRooms() as $room) {
          $code = PmsRoomMap::where('room_id', $room->id)->value('code');
          $codes[] = $code !== null ? (string) $code : '#'.$room->RoomNumber;
        }
        sort($codes);
        return $codes;
    }
}
