<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use Exception;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;

/**
 * What happens to a stay that ends, for the code that is not a request of the reception (the events of a PMS): the same steps as the check out
 * of the reception (Reservations::checkoutReservation): the reservation is closed, each room goes out dirty with a cleanup order.
 */
class StayActions extends Controller
{
    use ReservationSupport, RoomMessaging, RoomStateInFirebase, ServiceOrderSupport;

    /**
     * @param array|null $roomIds only these rooms go out (the others of the reservation stay); null: all of them and the reservation is closed
     * @return array ['result' => 'success'|'failed', 'error' => string]
     */
    public function checkout(Booking $booking, ?array $roomIds = null): array
    {
        $rooms = Room::where('ReservationNumber', $booking->id)->get();
        if ($roomIds !== null) {
          $rooms = $rooms->filter(function ($room) use ($roomIds) { return in_array((int) $room->id, $roomIds, true); })->values();
        }
        DB::beginTransaction();
        try {
          foreach ($rooms as $room) {
            $out = $this->checkOutRoomInDB($room);
            if ($out['res'] != 'success') {
              DB::rollBack();
              return ['result' => 'failed', 'error' => $out['error']];
            }
            $this->checkoutRoomInFirebase($room, $booking);
            $this->addCleanupOrderToRoom($room, (string) $booking->id, (int) $booking->RoomOrSuite);
          }
          // the reservation is over when no room of it is left
          if ($roomIds === null || Room::where('ReservationNumber', $booking->id)->count() == 0) {
            $this->closeReservation($booking);
          }
          DB::commit();
        } catch (Exception $e) {
          DB::rollBack();
          return ['result' => 'failed', 'error' => $e->getMessage()];
        }
        return ['result' => 'success', 'error' => ''];
    }

    // the PMS puts a free or dirty room out of order
    public function blockRoom(Room $room): bool
    {
        if (!$this->putRoomOutOfServiceInDB($room)) {
          return false;
        }
        if (!$this->setRoomOutOfServiceInFirebase($room)) {
          $room->roomStatus = 1;
          $room->save();
          return false;
        }
        return true;
    }

    public function unblockRoom(Room $room): bool
    {
        return $this->backRoomFromOutOfServiceInDB($room) && $this->backRoomFromOutOfServiceInFirebase($room);
    }
}
