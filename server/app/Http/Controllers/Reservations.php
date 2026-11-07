<?php

namespace App\Http\Controllers;

use App\Facades\Firebase;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Client;
use App\Models\Suite;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Projectsvariable;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;
use App\Http\Controllers\Concerns\UpcomingReservations;

class Reservations extends Controller
{
  use ReservationSupport, RoomMessaging, RoomStateInFirebase, ServiceOrderSupport, UpcomingReservations;

    public static function addClient(Request $request) {
      $validator = Validator::make($request->all(),[
        'first_name' => 'required|max:50|min:2',
        'last_name' => 'required|max:50|min:2',
        'mobile' => 'required|max:10|min:10|string|tenant_unique:clients,Mobile',
        'email' => 'max:50|nullable',
        'id_type' => 'required|in:ID,PASSPORT',
        'id_number' => 'required|max:20',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','insertedRow'=>'','error'=>$validator->errors()];
        return $result ;
      }
        try {
          $client = new Client();
          $client->Hotel = Tenant::id();
          $client->FirstName = $request->input('first_name') ;
          $client->LastName = $request->input('last_name') ;
          $client->Mobile = $request->input('mobile') ;
          $client->Email = $request->input('email') ;
          $client->IdType = $request->input('id_type') ;
          $client->IdNumber = $request->input('id_number') ;
          $client->save();
          $result = ['result'=>'success','insertedRow'=>$client,'error'=>''];
        }
        catch(Exception $e) {
          $result = ['result'=>'failed','insertedRow'=>null,'error'=>$e->getMessage()];
        }
      return $result ;
    }

    public function addRoomReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'first_name' => 'required|max:50|min:2',
        'last_name' => 'required|max:50|min:2',
        'mobile' => 'required|max:50|min:10',
        'email' => 'max:50|nullable|email',
        'id_type' => 'required|in:ID,PASSPORT',
        'id_number' => 'required|max:20',
        'start_date' => 'required|date',
        'nights' => 'required|numeric|min:1',
        'multi_rooms' => 'required|numeric|in:0,1',
        'add_rooms_ids' => 'required',
        'client_id' => 'required|numeric|min:1|tenant_exists:clients,id',
        'guest_control' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','reservation'=>null,'error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','reservation'=>'','error'=>'room id '.$request->input('room_id').' is unexists'];
      }
      // a reservation for a later day waits for its day: the room is not occupied now
      if ($this->startsLater($request->input('start_date'))) {
        return $this->addUpcomingReservation($request, $room);
      }
      $building = Building::find($room->building_id);
      $floor = Floor::find($room->floor_id);
      $firstName = $request->input('first_name');
      $lastName = $request->input('last_name');
      $idType = $request->input('id_type');
      $idNumber = $request->input('id_number');
      $mobile = $request->input('mobile');
      $multiRooms = $request->input('multi_rooms');
      $startDate = $request->input('start_date');
      $nights = $request->input('nights');
      $clientId = $request->input('client_id');
      $cardLink = $request->input('guest_control');
      $startMilli = strtotime($startDate);
      $endArr = getDate($startMilli+(60*60*24*$nights));
      $endDate = $endArr['year'].'-'.$endArr['mon'].'-'.$endArr['mday'];
      $addRoomsNumber = '';
      $addRoomsIds = $request->input('add_rooms_ids');
      if ($addRoomsIds != 0) {
        $ids = explode('-',$addRoomsIds);
      }
      $email = '';
      if ($request->input('email') != null) {
        $email = $request->input('email');
      }
      if ($multiRooms > 0) {
        // reservation is for room + additional room/s
        if ($room->roomStatus == 1) {
          if (count($ids) == 0) {
            return ['result'=>'failed','reservation'=>'','error'=>'additional room ids '.$request->input('add_rooms_ids').' is invailed'];
          }
          $rooms = array();
          for ($i=0;$i<count($ids);$i++) {
            if (empty($ids[$i]) == false) {
              $rooms[$i] = Room::find($ids[$i]);
              if ($rooms[$i] != null) {
                if ($i == 0) {
                  $addRoomsNumber = $rooms[$i]->RoomNumber ;
                }
                else {
                  $addRoomsNumber = $addRoomsNumber . '-' . $rooms[$i]->RoomNumber;
                }
              }
            }
          }
          $st = true ;
          for ($i=0;$i<count($rooms);$i++) {
            if ($rooms[$i]->roomStatus > 1) {
              $st = false ;
              break ;
            }
          }
          if ($st) {
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            DB::beginTransaction();
            $reserveRes = $this->insertReservation([
              'RoomNumber' => $room->RoomNumber,
              'ClientId' => $clientId,
              'Status' => 1,
              'RoomOrSuite' => 1,
              'MultiRooms' => 1,
              'AddRoomNumber' => $addRoomsNumber,
              'AddRoomId' => $addRoomsIds,
              'StartDate' => $startDate,
              'Nights' => $nights,
              'EndDate' => $endDate,
              'Hotel' => Tenant::id(),
              'BuildingNo' =>$building->buildingNo,
              'Floor' => $floor->floorNumber,
              'ClientFirstName' => $firstName,
              'ClientLastName' => $lastName,
              'IdType' => $idType,
              'IdNumber' => $idNumber,
              'MobileNumber' => $mobile,
              'Email' => $email,
              'Rating' => 0,
              'password'=>password_hash($randomNumber, PASSWORD_DEFAULT),
              'GuestControl'=>$cardLink
            ]);
            if ($reserveRes['res'] == 'success') {
              $reservation = $reserveRes['reservation'];
              $roomRes = $this->reserveRoomInDB($room,$reservation->id);
              if ($roomRes['res'] == 'success') {
                $room = $roomRes['room'];
                if($this->reserveRoomInFirebase($room,$reservation)) {
                  $this->sendMessageToRoom($room,$reservation,'message');
                  $this->checkinRoom($room,$reservation);
                  $res = "";
                  $res0 = "";
                  if ($this->isGuestApp() && $cardLink == 1) {
                    $res = $this->sendConfermationSMSToClient($room,$reservation,$randomNumber);
                    $res0 = $this->sendWhatsupOTP($randomNumber,$reservation->MobileNumber);
                  }
                  for ($i=0;$i<count($rooms);$i++) {
                    $roomResult = $this->reserveRoomInDB($rooms[$i],$reservation->id);
                    if ($roomResult['res'] == 'success') {
                      $this->reserveRoomInFirebase($rooms[$i],$reservation);
                      $this->sendMessageToRoom($rooms[$i],$reservation,'message');
                      $this->checkinRoom($rooms[$i],$reservation);
                    }
                    
                  }
                  DB::commit();
                  return ['result'=>'success','reservation'=>$reservation,'error'=>'','sms'=>$res,'wa' => $res0]; //,'sms'=>$res
                }
                else {
                  DB::rollBack();
                  return ['result'=>'failed','reservation'=>'','error'=>'unable to reserve room in firebase '];
                }
              }
              else {
                DB::rollBack();
                $error = $roomRes['error'];
                return ['result'=>'failed','reservation'=>'','error'=>'unable to reserve room '.$error];
              }
            }
            else {
              DB::rollBack();
              $error = $reserveRes['error'];
              return ['result'=>'failed','reservation'=>'','error'=>'unable to insert reservation '.$error];
            }
          }
          else {
            return ['result'=>'failed','reservation'=>'','error'=>'one of the additional rooms is already reserved or unready or out of service'];
          }
        }
        else if ($room->roomStatus == 2) {
          return ['result'=>'failed','reservation'=>'','error'=>'room '.$roomNumber.' is already reserved'];
        }
        else if ($room->roomStatus == 3) {
          return['result'=>'failed','reservation'=>'','error'=>'room '.$roomNumber.' is unready'];
        }
        else if ($room->roomStatus == 4) {
          return ['result'=>'failed','reservation'=>'','error'=>'room '.$roomNumber.' is out of service'];
        }
      }
      else {
        // reservation is for single room
        if ($room->roomStatus == 1) {
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::beginTransaction();
            $insertResult = $this->insertReservation([
                  'RoomNumber' => $room->RoomNumber,
                  'ClientId' => $clientId,
                  'Status' => 1,
                  'RoomOrSuite' => 1,
                  'MultiRooms' => 0,
                  'AddRoomNumber' => '0',
                  'AddRoomId' => $addRoomsIds,
                  'StartDate' => $startDate,
                  'Nights' => $nights,
                  'EndDate' => $endDate,
                  'Hotel' => Tenant::id(),
                  'BuildingNo' =>$building->buildingNo,
                  'Floor' => $floor->floorNumber,
                  'ClientFirstName' => $firstName,
                  'ClientLastName' => $lastName,
                  'IdType' => $idType,
                  'IdNumber' => $idNumber,
                  'MobileNumber' => $mobile,
                  'Email' => $email,
                  'Rating' => 0,
                  'password'=> password_hash($randomNumber, PASSWORD_DEFAULT),
                  'GuestControl' => $cardLink
            ]);
            if ($insertResult['res'] != 'success') {
              $error = $insertResult['error'];
              DB::rollback();
              return ['result'=>'failed','reservation'=>'','error'=>'error saving reservation '.$error];
             }
            $reservation = $insertResult['reservation'];
            $roomRes = $this->reserveRoomInDB($room,$reservation->id);
            if ($roomRes['res'] != 'success') {
              $error = $roomRes['error'];
              DB::rollback();
              return ['result'=>'failed','reservation'=>'','error'=>'error reserve room in database '.$error];
             }
            if($this->reserveRoomInFirebase($room,$reservation)) {
              DB::commit();
              $this->sendMessageToRoom($room,$reservation,'message');
              $this->checkinRoom($room,$reservation);
              $res = "";
              $res0 = "";
              if ($this->isGuestApp()) {
                $res = $this->sendConfermationSMSToClient($room,$reservation , $randomNumber);
                $res0 = $this->sendWhatsupOTP($randomNumber,$reservation->MobileNumber);
              }
              return ['result'=>'success','reservation'=>$reservation,'error'=>'','sms'=>$res,'wa' => $res0];//,'sms'=>$res
            }
            else {
              DB::rollback();
              return ['result'=>'failed','reservation'=>'','error'=>'error reserving room in firebase'];
            }
        }
        else if ($room->roomStatus == 2) {
          return ['result'=>'failed','reservation'=>'','error'=>'room '.$room->RoomNumber.' is already reserved'];
        }
        else if ($room->roomStatus == 3) {
          return  ['result'=>'failed','reservation'=>'','error'=>'room '.$room->RoomNumber.' is unready'];
        }
        else if ($room->roomStatus == 4) {
          return ['result'=>'failed','reservation'=>'','error'=>'room '.$room->RoomNumber.' is out of service'];
        }
      }
    }

    public function addSuiteReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'suite_id' => 'required|numeric',
        'first_name' => 'required|max:50|min:2',
        'last_name' => 'required|max:50|min:2',
        'mobile' => 'required|max:50|min:10',
        'email' => 'max:50|nullable',
        'id_type' => 'required|in:ID,PASSPORT',
        'id_number' => 'required|max:20',
        'start_date' => 'required|date',
        'nights' => 'required|numeric|min:1',
        'multi_rooms' => 'required|numeric|in:0,1',
        'add_rooms_ids' => 'required',
        'client_id' => 'required|numeric|min:1|tenant_exists:clients,id',
        'guest_control' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','reservation'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      $suite = Suite::find($request->input('suite_id'));
      if ($suite == null) {
        return ['result'=>'failed','reservation'=>'','error'=>'suite id '.$request->input('suite_id').' is unavailable'];
      }
      $firstName = $request->input('first_name');
      $lastName = $request->input('last_name');
      $mobile = $request->input('mobile');
      $idType = $request->input('id_type');
      $idNumber = $request->input('id_number');
      $startDate = $request->input('start_date');
      $nights = $request->input('nights');
      $startMilli = strtotime($startDate);
      $endArr = getDate($startMilli+(60*60*24*$nights));
      $endDate = $endArr['year'].'-'.$endArr['mon'].'-'.$endArr['mday'];
      $clientId = $request->input('client_id');
      $multiRooms = $request->input('multi_rooms');
      $addRoomsIds = $request->input('add_rooms_ids');
      $cardLink = $request->input('guest_control');
      if ($addRoomsIds != 0) {
        $ids = explode('-',$addRoomsIds);
      }
      $addRoomsNumber = '';
      $email = '';
      if ($request->input('email') != null ) {
        $email = $request->input('email');
      }
      if ($multiRooms > 0) {
        $suiteRooms = Room::where('SuiteId',$suite->id)->get();
            $st = true ;
            if ($suiteRooms == null || count($suiteRooms) == 0) {
              return ['result'=>'failed','reservation'=>'','error'=>'no rooms in suite number '.$suite->SuiteNumber];
            }
            for ($i=0;$i<count($suiteRooms);$i++) {
              if ($suiteRooms[$i]->roomStatus > 1) {
                $st = false ;
                break ;
              }
            }
            if ($st == false) {
              return ['result'=>'failed','reservation'=>null,'error'=>'one of the suite rooms is already reserved or unready or out of service'];
            }
            $additionalRooms = array();
            for ($i=0;$i<count($ids);$i++) {
              if (empty($ids[$i]) == false) {
                $additionalRooms[$i] = Room::find($ids[$i]);
                if ($additionalRooms[$i] != null) {
                  if ($i == 0) {
                    $addRoomsNumber = $rooms[$i]->RoomNumber ;
                  }
                  else {
                    $addRoomsNumber = $addRoomsNumber . '-' . $rooms[$i]->RoomNumber;
                  }
                }
              }
              
            }
            $stt = true ;
            for ($i=0;$i<count($additionalRooms);$i++) {
              if ($additionalRooms[$i]->roomStatus > 1) {
                $stt = false ;
                break ;
              }
            }
            if ($stt) {
              return ['result'=>'failed','reservation'=>'','error'=>'one of the additional rooms is already reserved or unready or out of service'];
            }
             $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            DB::beginTransaction();
            $reserveRes = $this->insertReservation([
              'RoomNumber' => $suite->SuiteNumber,
                'ClientId' => $clientId,
                'Status' => 1,
                'RoomOrSuite' => 2,
                'MultiRooms' => 1,
                'AddRoomNumber' => $addRoomsNumber,
                'AddRoomId' => $addRoomsIds,
                'StartDate' => $startDate,
                'Nights' => $nights,
                'EndDate' => $endDate,
                'Hotel' => Tenant::id(),
                'BuildingNo' =>$suite->Building,
                'Floor' => $suite->Floor,
                'ClientFirstName' => $firstName,
                'ClientLastName' => $lastName,
                'IdType' => $idType,
                'IdNumber' => $idNumber,
                'MobileNumber' => $mobile,
                'Email' => $email,
                'password'=>password_hash($randomNumber, PASSWORD_DEFAULT),
                'Rating' => 0
            ]);
            if ($reserveRes['res'] == 'success') {
              $reservation = $reserveRes['reservation'];
              $suiteRes = $this->reserveSuiteInDB($suite);
              if ($suiteRes['res'] == 'success') {
                if ($this->reserveSuiteInFirebase($suite)) {
                    $res = "";
                  if ($this->isGuestApp() && $cardLink == 1) {
                    $res = $this->sendConfermationSMSToClient($suiteRooms[0],$reservation,$randomNumber);
                  }
                  for ($i=0;$i<count($rooms);$i++) {
                    $rrRes = $this->reserveSuiteRoomInDB($suiteRooms[$i],$reservation->id);
                    if ($rrRes['res'] == 'success') {
                      $this->reserveRoomInFirebase($suiteRooms[$i],$reservation);
                      $this->sendMessageToRoom($suiteRooms[$i],$reservation,'message');
                      $this->checkinRoom($suiteRooms[$i],$reservation);
                    }
                  }
                  for ($i=0;$i<count($additionalRooms);$i++) {
                    $rrRes = $this->reserveRoomInDB($additionalRooms[$i],$reservation->id);
                    if ($rrRes['res'] == 'success') {
                      $this->reserveRoomInFirebase($additionalRooms[$i],$reservation);
                      $this->sendMessageToRoom($additionalRooms[$i],$reservation,'message');
                      $this->checkinRoom($additionalRooms[$i],$reservation);
                    }
                  }
                  DB::commit();
                  return ['result'=>'success','reservation'=>$reservation,'error'=>null,'sms'=>$res];//,'sms'=>$res
                }
              }
            }  
      }
      else {
        $rooms = Room::where('SuiteId',$suite->id)->get();
            $st = true ;
            if ($rooms == null  || count($rooms) == 0) {
              return ['result'=>'failed','reservation'=>'','error'=>'suite id '.$suiteId.' is unexists'];
            }
            for ($i=0;$i<count($rooms);$i++) {
              if ($rooms[$i]->roomStatus > 1) {
                $st = false ;
                break ;
              }
            }
              if ($st == false) {
                return ['result'=>'failed','reservation'=>'','error'=>'one of the suite rooms is already reserved or unready or out of service'];
              }
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
              DB::beginTransaction();
              $reservRes = $this->insertReservation([
                  'RoomNumber' => $suite->SuiteNumber,
                  'ClientId' => $clientId,
                  'Status' => 1,
                  'RoomOrSuite' => 2,
                  'MultiRooms' => $multiRooms,
                  'AddRoomNumber' => 0,
                  'AddRoomId' => $addRoomsIds,
                  'StartDate' => $startDate,
                  'Nights' => $nights,
                  'EndDate' => $endDate,
                  'Hotel' => Tenant::id(),
                  'BuildingNo' => $suite->Building,
                  'Floor' => $suite->Floor,
                  'ClientFirstName' => $firstName,
                  'ClientLastName' => $lastName,
                  'IdType' => $idType,
                  'IdNumber' => $idNumber,
                  'MobileNumber' => $mobile,
                  'Email' => $email,
                  'Rating' => 0,
                  'password'=>password_hash($randomNumber, PASSWORD_DEFAULT),
                  'GuestControl' => $cardLink
              ]);
              if ($reservRes['res'] == 'success') {
                $reservation = $reservRes['reservation'];
                $suiteRes = $this->reserveSuiteInDB($suite);
                if ($suiteRes['res'] == 'success') {
                  if($this->reserveSuiteInFirebase($suite)){
                      $res = "";
                      if ($this->isGuestApp() && $cardLink == 1) {
                        $res = $this->sendConfermationSMSToClient($rooms[0],$reservation,$randomNumber);
                      }
                    for ($i=0;$i<count($rooms);$i++) {
                      $this->reserveSuiteRoomInDB($rooms[$i],$reservation->id);
                      $this->reserveRoomInFirebase($rooms[$i],$reservation);
                      $this->sendMessageToRoom($rooms[$i],$reservation,'message');
                      $this->checkinRoom($rooms[$i],$reservation);
                    }
                    DB::commit();
                    return ['result'=>'success','reservation'=>$reservation,'error'=>'','sms'=>$res]; //,'sms'=>$res
                  }
                  else {
                    DB::rollBack();
                    return ['result'=>'failed','reservation'=>'','unable to reserve suite in firebase'];
                  }
                }
                else {
                  DB::rollBack();
                  $error = $suiteRes['error'];
                  return ['result'=>'failed','reservation'=>'','unable to save reservation '.$error];
                }
              }
              else {
                DB::rollBack();
                $error = $reservRes['error'];
                return ['result'=>'failed','reservation'=>'','unable to save reservation '.$error];
              }
      }
    }

    public function extendStay(Request $request) {
        $validator = Validator::make($request->all(),[
        'reservetion_id' => 'required|max:50|min:2|tenant_exists:bookings,id',
        'new_end' => 'required|date'
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','login'=>'','error'=>$validator->errors()];
        return $result ;
      }
      $reservation = Booking::find($request->reservetion_id);
      $newEnd = $request->new_end;
      $oldEnd = $reservation->EndDate;
      if (strtotime($oldEnd) >= strtotime($newEnd)) {
          return ['result'=>'failed','reservation'=>'','error'=>'new date is before or equal old date '];
      }
      $reservation->EndDate = $newEnd;
      $reservation->save();
      return ['result'=>'success','reservetion'=>$reservation,'error'=>''];
    }

    // new function 14-9-2026
    function checkReservationValidity(Request $request) 
    {
       $validator = Validator::make($request->all(),[
            'reservation_id' => 'required|numeric|tenant_exists:bookings,id',
       ]);
        
      if ($validator->fails())  
      {
        return response(['result'=>'failed','insertedRow'=>'','error'=>$validator->errors()],400);
      }    
      
      $reservation = Booking::find($request->reservation_id);
      
      if (!$reservation) 
      {
          return response(['result' => 'failed', 'code' => -1, 'error' => 'no such reservation'],400); 
      }
      
      if ($reservation->Status == 0) 
      {
        return response(['result' => 'failed', 'code' => -1, 'error' => 'reservation has checked out'],400);    
      }
      
      // a reservation that waits for its day: the guest sees its data and nothing to control yet
      if ($reservation->isUpcoming())
      {
        return response(['result' => 'success', 'code' => 1, 'stage' => 'upcoming', 'activates_at' => $reservation->activatesAt()->toIso8601String(), 'reservation' => $reservation, 'rooms' => $reservation->intendedRooms(), 'suite' => null],200);
      }

      // the dates are the ones of the hotel (its time zone and its checkout time), the same as the check of the token
      if (!$reservation->hasStarted())
      {
        return response(['result' => 'failed', 'code' => -1, 'error'=>'Reservation Start Date is '.substr($reservation->StartDate,0,10)],400);
      }

      if (!$reservation->isActive())
      {
        return response(['result' => 'failed', 'code' => -1, 'error'=>'Reservation Has Expired Please Call Reception'],400);
      }

      $rooms = Room::where('ReservationNumber',$reservation->id)->get();
      $suite = null;
      
      if ($reservation->RoomOrSuite == 2) {
          $suite = Suite::where('SuiteNumber', $reservation->RoomNumber)->first();
      }
      
      return response(['result' => 'success' , 'code' => 1, 'stage' => 'active', 'reservation' => $reservation, 'rooms' => $rooms, 'suite' => $suite],200);
    }

    public function getRoomReservation(Request $request) {
       $validator = Validator::make($request->all(),[
        'room_number' => 'required|numeric',
        'reservation_id' => 'required'
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','reservation'=>'','error'=>$validator->errors()];
        return $result ;
      }
      $R = Booking::find($request->reservation_id);
      if ($R == null) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation id '.$request->reservation_id.' is unavailable' ];
      }
      if ($R->RoomNumber != $request->room_number) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation id '.$request->reservation_id.' and room number '.$request->room_number.' is uncompatible' ];
      }
      if ($R->Status == 0) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation is already closed' ];
      }
      return ['result'=>'success', 'reservation'=>$R,'error'=>'' ];
    }

    public function getSuiteReservation(Request $request) {
       $validator = Validator::make($request->all(),[
        'suite_number' => 'required|numeric',
        'reservation_id' => 'required'
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','reservation'=>'','error'=>$validator->errors()];
        return $result ;
      }
      $R = Booking::find($request->reservation_id);
      if ($R == null) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation id '.$request->reservation_id.' is unavailable' ];
      }
      if ($R->RoomNumber != $request->suite_number) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation id '.$request->reservation_id.' and room number '.$request->suite_number.' is uncompatible' ];
      }
      if ($R->Status == 0) {
          return ['result'=>'failed', 'reservation'=>'','error'=>'reservation is already closed' ];
      }
      return ['result'=>'success', 'reservation'=>$R,'error'=>'' ];
    }

    public function searchClient(Request $request){
        $validator = Validator::make($request->all(),[
            'mode' => 'required',
            'word' => 'required',
        ]);
      if ($validator->fails())  {
        return ['result'=>'failed','clients'=>'','error'=>$validator->errors()];
      }
      if ($request->mode == 0) {
          $clients = Client::where('Mobile','LIKE','%'.$request->word.'%')->get();
          if ($clients == null) {
              return ['result'=>'failed','clients'=>'','error'=>'no clients found'];
          }
          return ['result'=>'success','clients'=>$clients,'error'=>''];
      }
      else if ($request->mode == 1) {
          $clients = Client::where('IdNumber','LIKE','%'.$request->word.'%')->get();
          if ($clients == null) {
              return ['result'=>'failed','clients'=>'','error'=>'no clients found'];
          }
          return ['result'=>'success','clients'=>$clients,'error'=>''];
      }
      else if ($request->mode == 2) {
          $clients = Client::where('FirstName','LIKE','%'.$request->word.'%')->orWhere('LastName','LIKE','%'.$request->word.'%')->get();
          if ($clients == null) {
              return ['result'=>'failed','clients'=>'','error'=>'no clients found'];
          }
          return ['result'=>'success','clients'=>$clients,'error'=>''];
      }
    }  //*

    public function modifyClient(Request $request) {
        $validator = Validator::make($request->all(),[
            'id' => 'required|numeric|tenant_exists:clients,id',
            'first_name' => 'max:50|min:2',
            'last_name' => 'max:50|min:2',
            'mobile' => 'string|max:10|min:10',
            'email' => 'max:50|nullable',
            'id_type' => 'in:ID,PASSPORT',
            'id_number' => 'max:20',
        ]);
      if ($validator->fails())  {
        return ['result'=>'failed','modify'=>'','error'=>$validator->errors()];
      }
       $client = Client::find($request->id);
       if ($request->first_name != null && $request->first_name != "") {
           $client->FirstName = $request->first_name;
       }
       if ($request->last_name != null && $request->last_name != "") {
           $client->LastName = $request->last_name;
       }
       if ($request->mobile != null && $request->mobile != "") {
           $client->Mobile = $request->mobile;
       }
       if ($request->email != null && $request->email != "") {
           $client->Email = $request->email;
       }
       if ($request->id_type != null && $request->id_type != "") {
           $client->IdType = $request->id_type;
       }
       if ($request->id_number != null && $request->id_number != "") {
           $client->IdNumber = $request->id_number;
       }
       try {
        $client->save();
        return ['result'=>'success','insertedRow'=>$client,'error'=>''];
       }
       catch(Exception $e) {
           return ['result'=>'failed','modify'=>'','error'=>$e->getMessage()];
       }
    }

    public function checkoutReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'reservation_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','reservation'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      $reservationId = $request->input('reservation_id');
      $reservation = Booking::find($reservationId);
      if ($reservation == null) {
        return ['result'=>'failed','reservation'=>'','error'=>'reservation id '.$reservationId.' is unavailable'];
      }
      $rooms = Room::where('ReservationNumber',$reservationId)->get();
      if ($rooms == null || count($rooms) == 0) {
        return ['result'=>'failed','reservation'=>$reservation,'error'=>'this reservation id '.$reservationId.' is not registred on any room or already checked out'];
      }
      $st = true;
      for ($i=0;$i<count($rooms);$i++) {
        if ($rooms[$i]->roomStatus == 1 || $rooms[$i]->roomStatus == 4) {
          $st = false ;
          break;
        }
      }
      if ($st == false) {
        return ['result'=>'failed','reservation'=>$reservation,'error'=>'room is not in checkin mode'];
      }
      DB::beginTransaction();
      try {
        if ($this->closeReservation($reservation)) {
            for ($i=0;$i<count($rooms);$i++) {
              $roomRes = $this->checkOutRoomInDB($rooms[$i]);
              if ($roomRes['res'] == 'success') {
                  $this->checkoutRoomInFirebase($rooms[$i],$reservation);
                  $this->addCleanupOrderToRoom($rooms[$i],$reservationId,$reservation->RoomOrSuite);
              }
              else {
                $error = $roomRes['error'];
                $result = ['result'=>'failed','reservation'=>null,'error'=>$error];
                DB::rollBack();
                return $result ;
              }
            }
            DB::commit();
            $result = ['result'=>'success','reservation'=>'checkout done','error'=>null];
            return $result ;
          }
          else {
            $result = ['result'=>'failed','reservation'=>null,'error'=>'reservation couldnot be closed'];
            DB::rollBack();
            return $result ;
          }
      }
      catch (Exception $e) {
        $result = ['result'=>'failed','reservation'=>null,'error'=>$e->getMessage()];
        DB::rollBack();
        return $result ;
      } 
    }

    public function getServiceUsers() {
      $response = Firebase::get($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers.json');
      $jsonObj = json_decode($response,true);
      return $jsonObj ;
    }

    function sendClientMessage(Request $request) {
        $validator = Validator::make($request->all(),[
        'reservation' => 'required|numeric',
          ]);
          if ($validator->fails())  {
            $result = ['result'=>'failed','login'=>'','error'=>$validator->errors()];
            return $result ;
          }
        $reservation = Booking::find($request->reservation);
        if ($reservation == null) {
            return ['result'=>'failed','login'=>'','error'=>'reservation '.$request->reservation.' is unexists'];
        }
        if ($this->isGuestApp() == false) {
            return ["statusCode"=>401,"message"=>"no guest app for this project"];
        }
        $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $reservation->password = password_hash($randomNumber, PASSWORD_DEFAULT);
        $reservation->save();
        $sms = $this->sendSMSToClient($reservation->MobileNumber, $randomNumber);
        $wa = $this->sendWhatsupOTP($randomNumber, $reservation->MobileNumber);
        return ['result'=>'success','sms'=>$sms,'wa'=>$wa,'error'=>''];
    }

    public function setReservationApi(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'first_name'  => 'required|max:50|min:2',
            'last_name'   => 'required|max:50|min:2',
            'mobile'      => 'required|max:10|min:10|string',
            'room_number' => 'required|string',
            'room_or_suite' =>'required|in:1,2',    //1=room ' 2=suite
            'start_date'  => 'required|date',
            'expire_date' => 'required|date|after_or_equal:start_date',
        ]);
        if ($validation->fails()) {
            return response([
                'result' => 'failed',
                'code'   => 422,
                'error'  => $validation->errors()
            ], 422);
        }
        DB::beginTransaction();
        try {
            $client = Client::where('Mobile', $request->mobile)->first();
            if (!$client) {
                $client = new Client();
                $client->Hotel = Tenant::id();
                $client->FirstName = $request->first_name ;
                $client->LastName = $request->last_name ;
                $client->Mobile =  $request->mobile ;
                $client->Email = $request->input('email') ;
                $client->IdType = 'ID';
                $client->IdNumber ='None' ;
                $client->save();                
                // $client = Client::create([
                //     'Hotel'     => 1 ,
                //     'FirstName' => $request->first_name,
                //     'LastName'  => $request->last_name,
                //     'Mobile'    => $request->mobile,
                //     'IdType'    =>'ID',
                //     'IdNumber'  =>'None',
                // ]);
            }
                //Resevation For ROOM
            if($request->room_or_suite == 1){
                $result = $this->reserveSingleRoom($request, $client);
            }else{
                $result = $this->reserveSuite($request, $client);
            }
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            return response([
                'result' => 'failed',
                'code' => 500,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function checkoutApi(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'room_number'   => 'required|string',
            'room_or_suite' => 'required|in:1,2',//1=room ' 2=suite
        ]);
        if ($validation->fails()) {
            return response([
                'result' => 'failed',
                'code' => 422,
                'error' => $validation->errors()
            ], 422);
        }
        $user = $request->attributes->get('staff');
        
        $room = Room::where('RoomNumber',$request->room_number)->first();
        if (!$room) {
            return response(['result' => 'failed','code' => 500,'error' => 'invalid room number']);
        }
        if ($room->roomStatus != 2) {
            return response(['result' => 'failed','code' => 500,'error' => 'room is not reserved']);
        }
        
        $reservation = Booking::find($room->ReservationNumber);
        if (!$reservation) {
            return response(['result' => 'failed','code' => 500,'error' => 'invalid reservation number']);
        }
        
        $rooms = Room::where('ReservationNumber',$reservation->id)->get();
        if ($rooms == null || count($rooms) == 0) {
            return response(['result'=>'failed','reservation'=>$reservation,'error'=>'this reservation id '.$reservation->id.' is not registred on any room or already checked out']);
        }
        
        DB::beginTransaction();
        try {
            if ($this->closeReservation($reservation)) {
                for ($i=0;$i<count($rooms);$i++) {
                  $roomRes = $this->checkOutRoomInDB($rooms[$i]);
                  if ($roomRes['res'] == 'success') {
                      $this->checkoutRoomInFirebase($rooms[$i],$reservation);
                      $this->addCleanupOrderToRoom($rooms[$i],$reservation->id,$reservation->RoomOrSuite);
                  }
                  else {
                    $error = $roomRes['error'];
                    $result = ['result'=>'failed','reservation'=>null,'error'=>$error];
                    DB::rollBack();
                    return $result ;
                  }
                }
                DB::commit();
                $result = ['result'=>'success','reservation'=>'checkout done','error'=>null];
                return $result ;
              }
              else {
                $result = ['result'=>'failed','reservation'=>null,'error'=>'reservation couldnot be closed'];
                DB::rollBack();
                return $result ;
              }
        }
        catch (Exception $e) {
            $result = ['result'=>'failed','reservation'=>null,'error'=>$e->getMessage()];
            DB::rollBack();
            return $result ;
        }
    }

    public function extendReservationApi (Request $request)
    {
        $validation = Validator::make($request->all(), [
            'mobile'          => 'required|string',
            'room_number'     => 'required|string',
            'new_expire_date' => 'required|date',
        ]);
        if ($validation->fails()) {
            return response([
                'result' => 'failed',
                'code'   => 422,
                'error'  => $validation->errors()
            ], 422);
        }
        DB::beginTransaction();
        try {
            $client = Client::where('Mobile', $request->mobile)->first();
            if (!$client) {
                return response([
                    'result' => 'failed',
                    'code'   => 404,
                    'error'  => 'Client not found'
                ], 404);
            }
            $reservation = Booking::where('RoomNumber', $request->room_number)
                ->where('ClientId', $client->id)
                ->where('Status', 1)
                ->first();
            if (!$reservation) {
                return response(['result' => 'failed','code'   => 404,'error'  => 'Active reservation not found'], 404);
            }
            if (Carbon::parse($request->new_expire_date)->lessThanOrEqualTo(Carbon::parse($reservation->EndDate))) {
                return response(['result' => 'failed','code'   => 409,'error'  => 'New expire date must be greater than current expire date'], 409);
            }
            $reservation->EndDate = $request->new_expire_date;
            $reservation->Nights = Carbon::parse($reservation->StartDate)->diffInDays(Carbon::parse($request->new_expire_date));
            $reservation->save();
            DB::commit();
            return response(['result' => 'success','code'   => 200,'message'=> 'Stay extended successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response(['result' => 'failed','code'   => 500,'error'  => $e->getMessage()], 500);
        }
    }

    // the reservations that wait for their day (with what happened when the activation was tried)
    public function getUpcomingReservations() {
      return ['result'=>'success','reservations'=>Booking::where('Status', Booking::UPCOMING)->orderBy('StartDate')->get(),'error'=>''];
    }

    // reception cancels a reservation that has not started: nothing was occupied, so only the reservation is closed
    public function cancelUpcomingReservation(Request $request) {
      $validator = Validator::make($request->all(),[
        'reservation_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','error'=>$validator->errors()],422);
      }
      $booking = Booking::find($request->reservation_id);
      if ($booking == null || (int) $booking->Status !== Booking::UPCOMING) {
        return ['result'=>'failed','error'=>'there is no upcoming reservation with this number'];
      }
      $this->closeReservation($booking);
      return ['result'=>'success','error'=>''];
    }
}
