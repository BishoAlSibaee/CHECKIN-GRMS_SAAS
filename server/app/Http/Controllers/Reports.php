<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Client;
use App\Models\Suite;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Serviceorder;
use App\Models\Serviceemployee;
use App\Models\Doorsopen;
use App\Models\Restaurantorder;

class Reports extends Controller
{
    public function getDoorOpensByRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_number' => 'required|numeric',
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','doors'=>'','error'=>$validator->errors()];
      }
      $room = Room::where('RoomNumber',$request->input('room_number'))->first();
      if ($room == null) {
        return ['result'=>'failed','doors'=>'','error'=>'room number '.$request->input('room_number').' is unavailable'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','doors'=>'','error'=>'start date is after end date '];
      }
      $opens = Doorsopen::where('Room',$room->RoomNumber)->whereBetween('Date',[$start,$end])->get();
      if ($opens != null && count($opens) > 0) {
        return ['result'=>'success','doors'=>$opens,'error'=>''];
      }
      else {
        return ['result'=>'failed','doors'=>'','error'=>'no opens in this period for room '.$room->RoomNumber];
      }
    }

    public function getDoorOpensByUser(Request $request) {
      $validator = Validator::make($request->all(),[
        'user_jobnumber' => 'required|numeric',
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','doors'=>'','error'=>$validator->errors()];
      }
      $user = Serviceemployee::where('jobNumber',$request->input('user_jobnumber'))->first();
      if ($user == null) {
        return ['result'=>'failed','doors'=>'','error'=>'job number '.$request->input('user_jobnumber').' is unavailable'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','doors'=>'','error'=>'start date is after end date '];
      }
      $opens = Doorsopen::where('JNum',$user->jobNumber)->whereBetween('Date',[$start,$end])->get();
      if ($opens != null && count($opens) > 0) {
        return ['result'=>'success','doors'=>$opens,'error'=>''];
      }
      else {
        return ['result'=>'success','doors'=>'','error'=>''];
      }
    }

    public function getServiceOrdersByRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','orders'=>'','error'=>'room id '.$request->input('room_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      //$startMilli = strtotime($start)*1000;
      //$endMilli = strtotime($end)*1000+86399999;
      $orders = Serviceorder::where('roomNumber',$room->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    // ------------------------------------------------------------------ the orders of many rooms at once
    // The same answer as getServiceOrdersByRoom / getFacilityOrdersByRoom (start_date, end_date in milliseconds), for the rooms of a building, of a floor,
    // or of the whole hotel: one request instead of one for each room.
    //   status      0 not done, 1 done, 2 both
    //   building_id, floor_id, room_id   (optional, together they narrow the rooms: ByBuilding needs building_id, ByFloor needs floor_id)
    //   order_type  (optional, service orders only) Cleanup, Laundry, RoomService, Checkout, SOS...

    public function getServiceOrdersByBuilding(Request $request) {
      return $this->ordersOfRooms($request, 'building_id', Serviceorder::class, 'roomNumber');
    }

    public function getServiceOrdersByFloor(Request $request) {
      return $this->ordersOfRooms($request, 'floor_id', Serviceorder::class, 'roomNumber');
    }

    public function getServiceOrdersByAll(Request $request) {
      return $this->ordersOfRooms($request, null, Serviceorder::class, 'roomNumber');
    }

    public function getFacilityOrdersByBuilding(Request $request) {
      return $this->ordersOfRooms($request, 'building_id', Restaurantorder::class, 'room');
    }

    public function getFacilityOrdersByFloor(Request $request) {
      return $this->ordersOfRooms($request, 'floor_id', Restaurantorder::class, 'room');
    }

    public function getFacilityOrdersByAll(Request $request) {
      return $this->ordersOfRooms($request, null, Restaurantorder::class, 'room');
    }

    private function ordersOfRooms(Request $request, ?string $required, string $orders, string $roomColumn) {
      $rules = [
        'start_date' => 'required', 'end_date' => 'required', 'status' => 'required|in:0,1,2',
        'building_id' => 'nullable|numeric', 'floor_id' => 'nullable|numeric', 'room_id' => 'nullable|numeric', 'order_type' => 'nullable|string|max:30',
      ];
      if ($required !== null) {
        $rules[$required] = 'required|numeric';
      }
      $validator = Validator::make($request->all(), $rules);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }

      $rooms = Room::query();
      foreach ([['building_id', Building::class, 'building', 'building_id'], ['floor_id', Floor::class, 'floor', 'floor_id'], ['room_id', Room::class, 'room', 'id']] as [$field, $model, $name, $column]) {
        if ($request->filled($field)) {
          $place = $model::find($request->input($field));
          if ($place == null) {
            return ['result'=>'failed','orders'=>'','error'=>$name.' id '.$request->input($field).' is unavailable'];
          }
          $rooms->where($column, $place->id);
        }
      }
      $query = $orders::whereIn($roomColumn, $rooms->pluck('RoomNumber'))->whereBetween('dateTime', [$start, $end]);
      if ($request->input('status') != 2) {
        $query->where('status', $request->input('status'));
      }
      if ($orders === Serviceorder::class && $request->filled('order_type')) {
        $query->where('dep', $request->input('order_type'));
      }
      $found = $query->get();
      return ['result'=>'success','orders'=>count($found) == 0 ? '' : $found,'error'=>''];
    }

    public function getFacilityOrdersByRoom(Request $request){
        $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','orders'=>'','error'=>'room id '.$request->input('room_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = Restaurantorder::where('room',$room->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getServiceOrdersBySuite(Request $request) {
      $validator = Validator::make($request->all(),[
        'suite_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $rooms = Room::where('SuiteId',$request->input('suite_id'))->get();
      if ($rooms == null || count($rooms) == 0) {
        return ['result'=>'failed','orders'=>'','error'=>'suite id '.$request->input('suite_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = null ;
      for ($i=0;$i<count($rooms);$i++) {
          if ($orders == null) {
                  $orders = Serviceorder::where('roomNumber',$rooms[$i]->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
              }
              else {
                  $orders = $orders->merge(Serviceorder::where('roomNumber',$rooms[$i]->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get());
              }
      }
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getFacilityOrdersBySuite(Request $request) {
      $validator = Validator::make($request->all(),[
        'suite_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $rooms = Room::where('SuiteId',$request->input('suite_id'))->get();
      if ($rooms == null || count($rooms) == 0) {
        return ['result'=>'failed','orders'=>'','error'=>'suite id '.$request->input('suite_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = null ;
      for ($i=0;$i<count($rooms);$i++) {
          if ($orders == null) {
                  $orders = Restaurantorder::where('room',$rooms[$i]->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
              }
              else {
                  $orders = $orders->merge(Restaurantorder::where('room',$rooms[$i]->RoomNumber)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get());
              }
      }
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getServiceOrdersByReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'reservation_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $reservation = Booking::find($request->input('reservation_id'));
      if ($reservation == null) {
        return ['result'=>'failed','orders'=>'','error'=>'reservation id '.$request->input('reservation_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = Serviceorder::where('Reservation',$reservation->id)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getFacilityOrdersByReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'reservation_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $reservation = Booking::find($request->input('reservation_id'));
      if ($reservation == null) {
        return ['result'=>'failed','orders'=>'','error'=>'reservation id '.$request->input('reservation_id').' is unavailable'];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = Restaurantorder::where('id',$reservation->id)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getServiceOrdersByOrderType(Request $request) {
      $validator = Validator::make($request->all(),[
        'order_type' => 'required|in:Cleanup,Laundry,RoomService,Checkout,Restaurant',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      //$startMilli = strtotime($start)*1000;
      //$endMilli = strtotime($end)*1000+86399999;
      $orderType = $request->input('order_type');
      $orders = Serviceorder::where('dep',$orderType)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getServiceOrdersByClient(Request $request) {
      $validator = Validator::make($request->all(),[
        'client_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $clientId = $request->input('client_id');
      $reservations = Booking::where('ClientId',$clientId)->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'failed','orders'=>'','error'=>'no reservations for client id '.$clientId];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = array();
      foreach($reservations as $reserv) {
          $ords = Serviceorder::where('Reservation',$reserv->id)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
          if ($ords != null && count($ords) >0) {
            foreach ($ords as $or) {
              array_push($orders,$or);
            }
          }
      }
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function getFacilityOrdersByClient(Request $request) {
      $validator = Validator::make($request->all(),[
        'client_id' => 'required|numeric',
        'start_date' => 'required',
        'end_date' => 'required',
        'status' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $status = $request->input('status');
      if ($status > 1 || $status < 0) {
        return ['result'=>'failed','orders'=>'','error'=>'status must be 0 or 1'];
      }
      $clientId = $request->input('client_id');
      $reservations = Booking::where('ClientId',$clientId)->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'failed','orders'=>'','error'=>'no reservations for client id '.$clientId];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','orders'=>'','error'=>'start date is after end date '];
      }
      $orders = array();
      foreach($reservations as $reserv) {
          $ords = Restaurantorder::where('Reservation',$reserv->id)->where('status',$status)->whereBetween('dateTime',[$start,$end])->get();
          if ($ords != null && count($ords) >0) {
            foreach ($ords as $or) {
              array_push($orders,$or);
            }
          }
      }
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'success','orders'=>'','error'=>''];
      }
      return ['result'=>'success','orders'=>$orders,'error'=>''];
    }

    public function searchReservationsByDate(Request $request) {
      $validator = Validator::make($request->all(),[
        'start_date' => 'required',
        'end_date' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservations'=>'','error'=>$validator->errors()];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if ($end < $start) {
        return ['result'=>'failed','reservations'=>'','error'=>'start date is after end date '];
      }
      $reservations = Booking::whereBetween('StartDate',[$start,$end])->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'success','reservations'=>'','error'=>''];
      }
      return ['result'=>'success','reservations'=>$reservations,'error'=>''];
    }

    public function searchReservationsByRoomId(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservations'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null ) {
        return ['result'=>'failed','reservations'=>'','error'=>'room id is invailed'];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','reservations'=>'','error'=>'start date is after end date '];
      }
      $reservations = Booking::where('RoomNumber',$room->RoomNumber)->whereBetween('StartDate',[$start,$end])->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'success','reservations'=>'','error'=>'no reservations in period from '.$start.' to '.$end.' for room number '.$room->RoomNumber];
      }
      return ['result'=>'success','reservations'=>$reservations,'error'=>''];
    }

    public function searchReservationsByClientId(Request $request) {
      $validator = Validator::make($request->all(),[
        'client_id' => 'required|numeric',
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservations'=>'','error'=>$validator->errors()];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','reservations'=>'','error'=>'start date is after end date '];
      }
      $clientId = $request->input('client_id');
      $reservations = Booking::where('ClientId',$clientId)->whereBetween('StartDate',[$start,$end])->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'success','reservations'=>'','error'=>'no reservations in period from '.$start.' to '.$end.' for client id '.$clientId];
      }
      return ['result'=>'success','reservations'=>$reservations,'error'=>''];
    }

    public function getOpenReservations(Request $request) {
      $validator = Validator::make($request->all(),[
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservations'=>'','error'=>$validator->errors()];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','reservations'=>'','error'=>'start date is after end date '];
      }
      $reservations = Booking::where('Status',1)->whereBetween('StartDate',[$start,$end])->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'success','reservations'=>'','error'=>'no reservations in period from '.$start.' to '.$end.' for client id '.$clientId];
      }
      return ['result'=>'success','reservations'=>$reservations,'error'=>''];
    }

    public function getClosedReservations(Request $request) {
      $validator = Validator::make($request->all(),[
        'start_date' => 'required|date',
        'end_date' => 'required|date',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservations'=>'','error'=>$validator->errors()];
      }
      $start = $request->input('start_date');
      $end = $request->input('end_date');
      if (strtotime($end) < strtotime($start)) {
        return ['result'=>'failed','reservations'=>'','error'=>'start date is after end date '];
      }
      $reservations = Booking::where('Status',0)->whereBetween('StartDate',[$start,$end])->get();
      if ($reservations == null || count($reservations) == 0) {
        return ['result'=>'success','reservations'=>'','error'=>'no reservations in period from '.$start.' to '.$end.' for client id '.$clientId];
      }
      return ['result'=>'success','reservations'=>$reservations,'error'=>''];
    }
}
