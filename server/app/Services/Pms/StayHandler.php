<?php

namespace App\Services\Pms;

use App\Http\Controllers\Activations;
use App\Http\Controllers\RoomMoves;
use App\Http\Controllers\StayActions;
use App\Models\Booking;
use App\Models\PmsRoomMap;
use App\Models\Room;
use Carbon\Carbon;

/**
 * The stays and the rooms (docs/pms-contract.md, section 5): check in and out, a stay that is longer or shorter, a guest moved to another room,
 * a room the PMS puts out of order. The reservation was made by reservation.created, so an event for a reservation GRMS does not know is refused
 * (reservation_not_found) and shown for review.
 */
class StayHandler implements PmsEventHandler
{
    public function types(): array
    {
        return ['stay.checked_in', 'stay.checked_out', 'stay.extended', 'stay.shortened', 'room.moved', 'room.blocked', 'room.unblocked'];
    }

    public function apply(array $event): array
    {
        $data = $event['data'];
        switch ($event['type']) {
          case 'room.blocked':
            return $this->block((string) $data['room']['code'], true);
          case 'room.unblocked':
            return $this->block((string) $data['room']['code'], false);
        }

        $booking = Booking::where('source', 'pms')->where('external_id', (string) $data['reservation']['id'])->first();
        if ($booking === null) {
          return $this->no('reservation_not_found');
        }
        switch ($event['type']) {
          case 'stay.checked_in':
            return $this->checkedIn($booking);
          case 'stay.checked_out':
            return $this->checkedOut($booking, $data['rooms'] ?? []);
          case 'room.moved':
            return $this->moved($booking, $data);
          default:
            return $this->changedEnd($booking, $data['rooms'] ?? []);
        }
    }

    // the guest arrived: the reservation becomes active now. A room that is not ready is not replaced by GRMS: the PMS owns the reservation, the
    // reception is told (with the free rooms of the type) and the move is made in the PMS (room.moved comes back).
    private function checkedIn(Booking $booking): array
    {
        if ((int) $booking->Status === Booking::ACTIVE) {
          return ['status' => 'accepted'];
        }
        if ((int) $booking->Status !== Booking::UPCOMING) {
          return $this->no('reservation_closed');
        }
        $result = app(Activations::class)->activate($booking, false);
        return $result['result'] === 'success' ? ['status' => 'accepted'] : $this->no('room_not_ready');
    }

    private function checkedOut(Booking $booking, array $rooms): array
    {
        if ((int) $booking->Status === Booking::CLOSED) {
          return ['status' => 'accepted'];
        }
        if ((int) $booking->Status === Booking::UPCOMING) {
          $booking->Status = Booking::CLOSED;   // it never started
          $booking->save();
          return ['status' => 'accepted'];
        }
        $ids = null;
        if (count($rooms) > 0 && $booking->isSuiteStay() && count($rooms) < $booking->intendedRooms()->count()) {
          return $this->no('suite_partial_cancel');   // a suite stay ends as a whole
        }
        if (count($rooms) > 0) {
          $ids = [];
          foreach ($rooms as $item) {
            $room = PmsRoomMap::roomFor((string) ($item['room']['code'] ?? ''));
            if ($room === null) {
              return $this->no('unknown_room');
            }
            $ids[] = (int) $room->id;
          }
        }
        $result = app(StayActions::class)->checkout($booking, $ids);
        return $result['result'] === 'success' ? ['status' => 'accepted'] : $this->no('checkout_failed');
    }

    // a longer or a shorter stay: the new end date of the rooms (one end date for the reservation: the latest of its rooms)
    private function changedEnd(Booking $booking, array $rooms): array
    {
        if ((int) $booking->Status === Booking::CLOSED) {
          return $this->no('reservation_closed');
        }
        $end = null;
        foreach ($rooms as $item) {
          $date = $item['check_out_date'] ?? null;
          if ($date === null || strtotime((string) $date) === false) {
            return $this->no('invalid_value');
          }
          $date = Carbon::parse(substr((string) $date, 0, 10));
          $end = $end === null || $date->gt($end) ? $date : $end;
        }
        if ($end === null || !$end->gt(Carbon::parse(substr((string) $booking->StartDate, 0, 10)))) {
          return $this->no('invalid_value');
        }
        foreach ($booking->roomNumbers() as $number) {
          if (!Booking::roomFreeBetween((int) $number, $booking->StartDate, $end->toDateString(), (int) $booking->id)) {
            return $this->no('room_not_free');
          }
        }
        $booking->EndDate = $end->toDateString();
        $booking->Nights = max(1, Carbon::parse(substr((string) $booking->StartDate, 0, 10))->diffInDays($end));
        $booking->save();
        return ['status' => 'accepted'];
    }

    private function moved(Booking $booking, array $data): array
    {
        if ($booking->isSuiteStay()) {
          // a move that involves a suite arrives as one reservation.updated with the final state of the stay (docs/pms-contract.md, section 5)
          return $this->no('suite_move_unsupported');
        }
        $from = PmsRoomMap::roomFor((string) ($data['from_room']['code'] ?? ''));
        $to = PmsRoomMap::roomFor((string) ($data['to_room']['code'] ?? ''));
        if ($from === null || $to === null) {
          return $this->no('unknown_room');
        }
        if ((int) $booking->Status === Booking::CLOSED) {
          return $this->no('reservation_closed');
        }
        if ((int) $booking->Status === Booking::UPCOMING) {
          // nothing is occupied yet: the reservation names the other room
          if (!in_array((int) $from->RoomNumber, $booking->roomNumbers(), true)) {
            return $this->no('room_mismatch');
          }
          if (!Booking::roomFreeBetween((int) $to->RoomNumber, $booking->StartDate, $booking->EndDate, (int) $booking->id)) {
            return $this->no('room_not_free');
          }
          $booking->replaceRoom($from, $to);
          $booking->save();
          return ['status' => 'accepted'];
        }
        $result = app(RoomMoves::class)->move((int) $booking->id, (int) $from->id, (int) $to->id, 0, 'pms', 'moved in the PMS');
        return $result['result'] === 'success' ? ['status' => 'accepted'] : $this->no($result['code'] ?? 'move_failed');
    }

    // the PMS puts a room out of order or brings it back
    private function block(string $code, bool $block): array
    {
        $room = PmsRoomMap::roomFor($code);
        if ($room === null) {
          return $this->no('unknown_room');
        }
        $actions = app(StayActions::class);
        if ($block) {
          if ((int) $room->roomStatus === 4) {
            return ['status' => 'accepted'];
          }
          if ((int) $room->roomStatus === 2) {
            return $this->no('room_occupied');
          }
          return $actions->blockRoom($room) ? ['status' => 'accepted'] : $this->no('block_failed');
        }
        if ((int) $room->roomStatus !== 4) {
          return ['status' => 'accepted'];
        }
        return $actions->unblockRoom($room) ? ['status' => 'accepted'] : $this->no('block_failed');
    }

    private function no(string $reason): array
    {
        return ['status' => 'rejected', 'reason' => $reason];
    }
}
