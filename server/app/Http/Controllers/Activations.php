<?php

namespace App\Http\Controllers;

use App\Jobs\NotifyDepartments;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomMove;
use App\Support\Tenant;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;

/**
 * An upcoming reservation (made for a later day, the rooms are not occupied) becomes active: its rooms are taken as in a reservation made for today.
 * It happens by itself at the check-in time of the hotel (the command bookings:activate, every minute), or by hand from the reception.
 * A room that is not ready (the guest before has not left, the room is dirty or out of service) is replaced by a free room of the same type and
 * the reception is told; when there is none the reservation stays upcoming and the reception is told that too.
 */
class Activations extends Controller
{
    use ReservationSupport, RoomMessaging, RoomStateInFirebase, ServiceOrderSupport;

    // reception activates a reservation before its time (the guest arrived early and the room is ready)
    public function activateReservation(Request $request)
    {
        $validator = Validator::make($request->all(),[
          'reservation_id' => 'required|numeric',
        ]);
        if ($validator->fails())  {
          return response(['result'=>'failed','error'=>$validator->errors()],422);
        }
        $booking = Booking::find($request->reservation_id);
        if ($booking == null) {
          return ['result'=>'failed','error'=>'reservation '.$request->reservation_id.' is unavailable'];
        }
        return $this->activate($booking);
    }

    public function activate(Booking $booking, bool $substitute = true): array
    {
        if ((int) $booking->Status !== Booking::UPCOMING) {
          return ['result'=>'failed','error'=>'the reservation is not an upcoming one'];
        }
        if ($booking->isSuiteStay()) {
          return $this->activateSuite($booking);
        }

        $wanted = $booking->intendedRooms();
        if (count($wanted) == 0) {
          return $this->blocked($booking, 'the rooms of the reservation do not exist any more');
        }

        DB::beginTransaction();
        try {
          $taken = [];
          $replaced = [];
          foreach ($wanted as $room) {
            $chosen = $this->isFree($room) ? $room : null;
            if ($chosen === null && $substitute) {
              $chosen = $this->freeRoomLike($room, $taken, $wanted);
            }
            if ($chosen === null) {
              DB::rollBack();
              if (!$substitute) {
                // the PMS owns the reservation: the reception moves the guest there, GRMS only says which rooms are free
                $free = Room::where('roomStatus', 1)->where('ReservationNumber', 0)->where('SuiteStatus', '!=', 2)->where('RoomType', $room->RoomType)->orderBy('RoomNumber')->limit(8)->pluck('RoomNumber')->implode(', ');
                return $this->blocked($booking, 'room '.$room->RoomNumber.' is not ready. '.($free !== '' ? 'Free rooms of the same type: '.$free.'. ' : 'No free room of the same type. ').'Move the guest in the PMS.');
              }
              return $this->blocked($booking, 'room '.$room->RoomNumber.' is not ready and no free room of the same type is available');
            }
            $taken[] = $chosen->id;
            if ($chosen->id !== $room->id) {
              $replaced[] = [$room, $chosen];
            }
          }

          $booking->Status = Booking::ACTIVE;
          // activated by hand before its day (the guest arrived early): the stay starts today
          if ($booking->startsAt()->isFuture()) {
            $booking->StartDate = now(optional(Tenant::hotel())->timezone ?: config('app.timezone'))->toDateString();
          }
          $booking->ActivationNote = null;
          foreach ($replaced as [$from, $to]) {
            $booking->replaceRoom($from, $to);
          }
          $booking->save();

          foreach ($taken as $id) {
            $room = Room::find($id);
            $res = $this->reserveRoomInDB($room, $booking->id);
            if ($res['res'] != 'success' || !$this->reserveRoomInFirebase($room, $booking)) {
              DB::rollBack();
              return $this->blocked($booking, 'unable to take room '.$room->RoomNumber);
            }
            $this->sendMessageToRoom($room, $booking, 'message');
            $this->checkinRoom($room, $booking);
          }

          $note = null;
          foreach ($replaced as [$from, $to]) {
            RoomMove::create([
              'booking_id' => $booking->id, 'from_room_id' => $from->id, 'to_room_id' => $to->id,
              'from_room_number' => $from->RoomNumber, 'to_room_number' => $to->RoomNumber,
              'moved_by' => 0, 'source' => 'system', 'reason' => 'room not ready at the check-in time',
            ]);
            $note .= 'Room '.$from->RoomNumber.' was not ready: '.$booking->ClientFirstName.' '.$booking->ClientLastName.' was given room '.$to->RoomNumber.'. ';
          }
          if ($note !== null) {
            $booking->ActivationNote = trim($note);
            $booking->save();
          }
          DB::commit();
        } catch (Exception $e) {
          DB::rollBack();
          return $this->blocked($booking, $e->getMessage());
        }

        if ($booking->ActivationNote) {
          $this->tellReception('Guest moved to another room', $booking->ActivationNote);
        }
        return ['result'=>'success','error'=>'','reservation'=>$booking->fresh(),'message'=>$booking->ActivationNote ?: 'the reservation is active'];
    }

    // a whole suite: all its rooms must be ready (a suite is never replaced by another one: the reception is told)
    private function activateSuite(Booking $booking): array
    {
        $suite = $booking->suite();
        $rooms = $booking->intendedRooms();
        if ($suite === null || count($rooms) == 0) {
          return $this->blocked($booking, 'the suite of the reservation does not exist any more');
        }
        if ((int) $suite->Status !== 0) {
          return $this->blocked($booking, 'suite '.$suite->SuiteNumber.' is not free');
        }
        foreach ($rooms as $room) {
          if (!$this->isFree($room)) {
            return $this->blocked($booking, 'room '.$room->RoomNumber.' of suite '.$suite->SuiteNumber.' is not ready. The guest of the suite waits: make the room ready or move the guest at the PMS.');
          }
        }
        DB::beginTransaction();
        try {
          $booking->Status = Booking::ACTIVE;
          if ($booking->startsAt()->isFuture()) {
            $booking->StartDate = now(optional(Tenant::hotel())->timezone ?: config('app.timezone'))->toDateString();
          }
          $booking->ActivationNote = null;
          $booking->save();
          $res = $this->reserveSuiteInDB($suite);
          if ($res['res'] != 'success' || !$this->reserveSuiteInFirebase($suite)) {
            DB::rollBack();
            return $this->blocked($booking, 'unable to take suite '.$suite->SuiteNumber);
          }
          foreach ($rooms as $room) {
            $taken = $this->reserveSuiteRoomInDB($room, $booking->id);
            if ($taken['res'] != 'success' || !$this->reserveRoomInFirebase($room, $booking)) {
              DB::rollBack();
              return $this->blocked($booking, 'unable to take room '.$room->RoomNumber);
            }
            $this->sendMessageToRoom($room, $booking, 'message');
            $this->checkinRoom($room, $booking);
          }
          DB::commit();
        } catch (Exception $e) {
          DB::rollBack();
          return $this->blocked($booking, $e->getMessage());
        }
        return ['result'=>'success','error'=>'','reservation'=>$booking->fresh(),'message'=>'the suite is taken'];
    }

    private function isFree(Room $room): bool
    {
        return (int) $room->roomStatus === 1 && (int) $room->ReservationNumber === 0 && (int) $room->SuiteStatus !== 2;
    }

    // a free room of the same type, on the same floor first; not one that another upcoming reservation waits for, not one already chosen
    private function freeRoomLike(Room $room, array $taken, $wanted): ?Room
    {
        $reserved = [];
        foreach (Booking::where('Status', Booking::UPCOMING)->get() as $other) {
          foreach ($other->intendedRooms() as $r) {
            $reserved[] = $r->id;
          }
        }
        $exclude = array_merge($taken, $reserved, $wanted->pluck('id')->all());
        return Room::where('roomStatus', 1)->where('ReservationNumber', 0)->where('SuiteStatus', '!=', 2)
          ->where('RoomType', $room->RoomType)
          ->whereNotIn('id', $exclude)
          ->orderByRaw('(Floor = ?) DESC', [$room->Floor])
          ->orderBy('RoomNumber')
          ->first();
    }

    // the reservation stays upcoming; the reception is told once for each reason
    private function blocked(Booking $booking, string $reason): array
    {
        $booking = Booking::find($booking->id);
        if ($booking != null && $booking->ActivationNote !== $reason) {
          $booking->ActivationNote = $reason;
          $booking->save();
          $this->tellReception('Reservation could not be activated', $booking->ClientFirstName.' '.$booking->ClientLastName.': '.$reason);
        }
        return ['result'=>'failed','error'=>$reason];
    }

    private function tellReception(string $title, string $body)
    {
        NotifyDepartments::dispatch(['Reception', 'Admin'], $title, $body)->afterCommit();
    }
}
