<?php

namespace App\Services\Pms;

use App\Models\Booking;
use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsRoomMap;
use Carbon\Carbon;

/**
 * The comparison of the two systems (docs/pms-contract.md, section 7): the reservations in house on a day and the charges posted that day.
 * Both sides give the same lists (GET .../reconcile?date=); the differences are written for review and nothing is corrected by itself.
 */
class PmsReconciler
{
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
        return ['date' => $date->toDateString(), 'reservations' => $reservations, 'charges' => $charges];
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
