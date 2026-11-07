<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Support\Tenant;
use Illuminate\Http\Request;

/**
 * A reservation made for a later day: it is saved with its code and the guest gets the code at once, but the rooms are not occupied
 * (the guest before may still be in them). It becomes active at the check-in time of its day (see Activations).
 */
trait UpcomingReservations
{
    // the start date is after today in the time zone of the hotel
    public function startsLater($startDate): bool
    {
        $zone = optional(Tenant::hotel())->timezone ?: config('app.timezone');
        return \Carbon\Carbon::parse(substr((string) $startDate, 0, 10), $zone)->startOfDay()->gt(\Carbon\Carbon::now($zone)->startOfDay());
    }

    public function addUpcomingReservation(Request $request, Room $room)
    {
        $rooms = [$room];
        $addIds = (string) $request->input('add_rooms_ids');
        if ((int) $request->input('multi_rooms') > 0 && $addIds !== '0') {
          foreach (Booking::parseRoomIds($addIds) as $id) {
            $extra = Room::find($id);
            if ($extra == null) {
              return ['result'=>'failed','reservation'=>'','error'=>'additional room id '.$id.' is unavailable'];
            }
            $rooms[] = $extra;
          }
        }

        $startDate = $request->input('start_date');
        $nights = (int) $request->input('nights');
        $endArr = getDate(strtotime($startDate) + (60 * 60 * 24 * $nights));
        $endDate = $endArr['year'].'-'.$endArr['mon'].'-'.$endArr['mday'];

        foreach ($rooms as $r) {
          if (!Booking::roomFreeBetween((int) $r->RoomNumber, $startDate, $endDate)) {
            return ['result'=>'failed','reservation'=>'','error'=>'room '.$r->RoomNumber.' is already reserved in these days'];
          }
        }

        $building = Building::find($room->building_id);
        $floor = Floor::find($room->floor_id);
        $others = array_slice($rooms, 1);
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cardLink = $request->input('guest_control');
        $saved = $this->insertReservation([
          'RoomNumber' => $room->RoomNumber,
          'ClientId' => $request->input('client_id'),
          'Status' => Booking::UPCOMING,
          'RoomOrSuite' => 1,
          'MultiRooms' => count($others) > 0 ? 1 : 0,
          'AddRoomNumber' => count($others) > 0 ? implode('-', array_map(function ($r) { return $r->RoomNumber; }, $others)) : '',
          'AddRoomId' => count($others) > 0 ? implode('-', array_map(function ($r) { return $r->id; }, $others)) : '0',
          'StartDate' => $startDate,
          'Nights' => $nights,
          'EndDate' => $endDate,
          'Hotel' => Tenant::id(),
          'BuildingNo' => $building->buildingNo,
          'Floor' => $floor->floorNumber,
          'ClientFirstName' => $request->input('first_name'),
          'ClientLastName' => $request->input('last_name'),
          'IdType' => $request->input('id_type'),
          'IdNumber' => $request->input('id_number'),
          'MobileNumber' => $request->input('mobile'),
          'Email' => (string) $request->input('email'),
          'Rating' => 0,
          'password' => password_hash($code, PASSWORD_DEFAULT),
          'GuestControl' => $cardLink,
        ]);
        if ($saved['res'] != 'success') {
          return ['result'=>'failed','reservation'=>'','error'=>'error saving reservation '.$saved['error']];
        }
        $reservation = $saved['reservation'];

        $sms = '';
        $wa = '';
        // the code goes out when the reservation is made, as for a reservation of today
        if ($this->isGuestApp() && $cardLink == 1) {
          $sms = $this->sendConfermationSMSToClient($room, $reservation, $code);
          $wa = $this->sendWhatsupOTP($code, $reservation->MobileNumber);
        }
        return ['result'=>'success','reservation'=>$reservation,'error'=>'','stage'=>'upcoming','sms'=>$sms,'wa'=>$wa];
    }
}
