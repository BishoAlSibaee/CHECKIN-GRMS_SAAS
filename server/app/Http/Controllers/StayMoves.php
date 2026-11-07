<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomMove;
use App\Models\Suite;
use Exception;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;

/**
 * A stay that is on goes to other rooms as a whole, because a suite is on one side of the move (suite -> another suite, suite -> ordinary rooms,
 * ordinary rooms -> a suite). The PMS sends it as one reservation.updated with the final state of the stay (docs/pms-contract.md, section 5).
 * What is left goes out dirty with a cleanup order, what is taken is taken as in a booking made today, the guest and his controls follow (his access
 * is the rooms that carry his reservation number), and every pair is written in the log of the moves with the source of the PMS.
 */
class StayMoves extends Controller
{
    use ReservationSupport, RoomMessaging, RoomStateInFirebase, ServiceOrderSupport;

    /**
     * @param Room[] $rooms the rooms of the stay after the move
     * @param Suite|null $suite the suite of the stay after the move (null: ordinary rooms)
     * @return array the answer of the event: accepted, or rejected with the reason
     */
    public function moveWholeStay(Booking $booking, array $rooms, ?Suite $suite): array
    {
        $old = $booking->intendedRooms()->values()->all();
        $oldSuite = $booking->suite();
        $oldIds = array_map(function ($room) { return (int) $room->id; }, $old);
        $newIds = array_map(function ($room) { return (int) $room->id; }, $rooms);

        // the rooms and the suite that are taken now must be free (what the stay holds already does not count)
        foreach ($rooms as $room) {
          if (in_array((int) $room->id, $oldIds, true)) {
            continue;
          }
          $fresh = Room::find($room->id);
          if ($fresh === null || (int) $fresh->roomStatus !== 1 || (int) $fresh->ReservationNumber !== 0 || (int) $fresh->SuiteStatus === 2) {
            return ['status' => 'rejected', 'reason' => 'room_not_free'];
          }
          if (!Booking::roomFreeBetween((int) $room->RoomNumber, $booking->StartDate, $booking->EndDate, (int) $booking->id)) {
            return ['status' => 'rejected', 'reason' => 'room_not_free'];
          }
        }
        if ($suite !== null && (!$oldSuite || (int) $oldSuite->id !== (int) $suite->id) && (int) $suite->Status !== 0) {
          return ['status' => 'rejected', 'reason' => 'room_not_free'];
        }

        DB::beginTransaction();
        try {
          // 1. what the stay leaves goes out (a suite goes out with its rooms)
          foreach ($old as $room) {
            if (in_array((int) $room->id, $newIds, true) && (($suite === null) === ($oldSuite === null))) {
              continue;   // the same room in the same kind of stay: nothing changes for it
            }
            $room = Room::find($room->id);
            $out = $this->checkOutRoomInDB($room);
            if ($out['res'] != 'success') {
              DB::rollBack();
              return ['status' => 'rejected', 'reason' => 'move_failed'];
            }
            $this->checkoutRoomInFirebase($room, $booking);
            $this->addCleanupOrderToRoom($room, (string) $booking->id, (int) $booking->RoomOrSuite);
          }

          // 2. the booking names its new rooms
          if ($suite !== null) {
            $booking->setSuite($suite);
          } else {
            $booking->RoomOrSuite = 1;
            $booking->setRooms($rooms);
          }
          $booking->save();

          // 3. what the stay takes
          if ($suite !== null) {
            $suite = Suite::find($suite->id);
            if ((int) $suite->Status !== 1) {
              $taken = $this->reserveSuiteInDB($suite);
              if ($taken['res'] != 'success' || !$this->reserveSuiteInFirebase($suite)) {
                DB::rollBack();
                return ['status' => 'rejected', 'reason' => 'move_failed'];
              }
            }
          }
          foreach ($rooms as $room) {
            $room = Room::find($room->id);
            if ((int) $room->ReservationNumber === (int) $booking->id && (int) $room->roomStatus === 2 && ($suite !== null) === ((int) $room->SuiteStatus === 2)) {
              continue;   // the stay holds it already, in the same kind
            }
            $taken = $suite !== null ? $this->reserveSuiteRoomInDB($room, $booking->id) : $this->reserveRoomInDB($room, $booking->id);
            if ($taken['res'] != 'success' || !$this->reserveRoomInFirebase($room, $booking)) {
              DB::rollBack();
              return ['status' => 'rejected', 'reason' => 'move_failed'];
            }
            $this->sendMessageToRoom($room, $booking, 'message');
            $this->checkinRoom($room, $booking);
          }

          // 4. the log of the moves: the rooms that were left, in order, and the rooms that were taken
          $left = array_values(array_filter($old, function ($room) use ($newIds) { return !in_array((int) $room->id, $newIds, true); }));
          $took = array_values(array_filter($rooms, function ($room) use ($oldIds) { return !in_array((int) $room->id, $oldIds, true); }));
          for ($i = 0; $i < min(count($left), count($took)); $i++) {
            RoomMove::create([
              'booking_id' => $booking->id, 'from_room_id' => $left[$i]->id, 'to_room_id' => $took[$i]->id,
              'from_room_number' => $left[$i]->RoomNumber, 'to_room_number' => $took[$i]->RoomNumber,
              'moved_by' => 0, 'source' => 'pms', 'reason' => 'the stay moved in the PMS',
            ]);
          }
          DB::commit();
        } catch (Exception $e) {
          DB::rollBack();
          return ['status' => 'rejected', 'reason' => 'move_failed'];
        }
        return ['status' => 'accepted'];
    }
}
