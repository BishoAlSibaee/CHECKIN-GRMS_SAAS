<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomMove;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;

/**
 * Moving a guest to another room during the stay (the room is not good, the guest asks for another, the PMS moved him).
 */
class RoomMoves extends Controller
{
    use ReservationSupport, RoomMessaging, RoomStateInFirebase, ServiceOrderSupport;

    // reception moves a guest: the old room goes out as after a check out (dirty, a cleanup order), the new one is taken as in a reservation
    public function moveRoom(Request $request)
    {
        $validator = Validator::make($request->all(),[
          'reservation_id' => 'required|numeric',
          'from_room_id' => 'required|numeric',
          'to_room_id' => 'required|numeric|different:from_room_id',
          'reason' => 'nullable|string|max:200',
        ]);
        if ($validator->fails())  {
          return response(['result'=>'failed','error'=>$validator->errors()],422);
        }
        $employee = $request->attributes->get('staff');
        return $this->move((int) $request->reservation_id, (int) $request->from_room_id, (int) $request->to_room_id, $employee ? (int) $employee->id : 0, 'reception', (string) $request->input('reason', ''));
    }

    // the move itself, used by the reception, by the activation of an upcoming reservation and by the PMS (source 'pms')
    public function move(int $reservationId, int $fromRoomId, int $toRoomId, int $employeeId, string $source, string $reason = '')
    {
        $booking = Booking::find($reservationId);
        if ($booking == null) {
          return ['result'=>'failed','error'=>'reservation '.$reservationId.' is unavailable'];
        }
        if ((int) $booking->Status !== Booking::ACTIVE) {
          return ['result'=>'failed','code'=>'not_active','error'=>'only a reservation that is in the house can be moved'];
        }
        if ((int) $booking->RoomOrSuite !== 1) {
          return ['result'=>'failed','error'=>'the move of a suite is not supported'];
        }
        $from = Room::find($fromRoomId);
        $to = Room::find($toRoomId);
        if ($from == null || $to == null) {
          return ['result'=>'failed','error'=>'room is unavailable'];
        }
        if ((int) $from->ReservationNumber !== (int) $booking->id) {
          return ['result'=>'failed','code'=>'room_mismatch','error'=>'room '.$from->RoomNumber.' does not belong to this reservation'];
        }
        if ((int) $to->roomStatus !== 1 || (int) $to->ReservationNumber !== 0 || (int) $to->SuiteStatus === 2) {
          return ['result'=>'failed','code'=>'room_not_free','error'=>'room '.$to->RoomNumber.' is not free'];
        }

        DB::beginTransaction();
        try {
          // the new room is taken first, so a failure leaves the guest where he is
          $taken = $this->reserveRoomInDB($to, $booking->id);
          if ($taken['res'] != 'success') {
            DB::rollBack();
            return ['result'=>'failed','error'=>'unable to take room '.$to->RoomNumber.': '.$taken['error']];
          }
          if (!$this->reserveRoomInFirebase($to, $booking)) {
            DB::rollBack();
            return ['result'=>'failed','error'=>'unable to take room '.$to->RoomNumber.' in the database of the devices'];
          }

          $freed = $this->checkOutRoomInDB($from);
          if ($freed['res'] != 'success') {
            DB::rollBack();
            return ['result'=>'failed','error'=>'unable to free room '.$from->RoomNumber.': '.$freed['error']];
          }
          $this->checkoutRoomInFirebase($from, $booking);
          $this->addCleanupOrderToRoom($from, (string) $booking->id, 1);

          $booking->replaceRoom($from, $to);
          $booking->save();

          $this->sendMessageToRoom($to, $booking, 'message');
          $this->checkinRoom($to, $booking);

          RoomMove::create([
            'booking_id' => $booking->id, 'from_room_id' => $from->id, 'to_room_id' => $to->id,
            'from_room_number' => $from->RoomNumber, 'to_room_number' => $to->RoomNumber,
            'moved_by' => $employeeId, 'source' => $source, 'reason' => $reason === '' ? null : $reason,
          ]);
          DB::commit();
        } catch (Exception $e) {
          DB::rollBack();
          return ['result'=>'failed','error'=>$e->getMessage()];
        }
        return [
          'result'=>'success','error'=>'',
          'from_room'=>$from->RoomNumber,'to_room'=>$to->RoomNumber,
          'message'=>'the guest was moved from room '.$from->RoomNumber.' to room '.$to->RoomNumber,
        ];
    }
}
