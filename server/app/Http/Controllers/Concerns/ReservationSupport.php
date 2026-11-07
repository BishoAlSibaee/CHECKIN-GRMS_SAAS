<?php

namespace App\Http\Controllers\Concerns;

use App\Facades\Firebase;
use App\Support\Tenant;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Suite;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Floor;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Exception;

trait ReservationSupport
{
    public function insertReservation(array $params) {
      $reserve = new Booking() ;
      $reserve->RoomNumber = $params['RoomNumber'];
      $reserve->ClientId = $params['ClientId'];
      $reserve->Status = $params['Status'];
      $reserve->RoomOrSuite = $params['RoomOrSuite'];
      $reserve->MultiRooms = $params['MultiRooms'];
      $reserve->AddRoomNumber = $params['AddRoomNumber'];
      $reserve->AddRoomId = $params['AddRoomId'];
      $reserve->StartDate = $params['StartDate'];
      $reserve->Nights = $params['Nights'];
      $reserve->EndDate = $params['EndDate'];
      $reserve->Hotel = $params['Hotel'];
      $reserve->BuildingNo = $params['BuildingNo'];
      $reserve->Floor = $params['Floor'];
      $reserve->ClientFirstName = $params['ClientFirstName'];
      $reserve->ClientLastName = $params['ClientLastName'];
      $reserve->IdType = $params['IdType'];
      $reserve->IdNumber = $params['IdNumber'];
      $reserve->MobileNumber = $params['MobileNumber'];
      $reserve->Email = $params['Email'];
      $reserve->Rating = $params['Rating']; 
      $reserve->password = $params['password']; 
      $reserve->GuestControl = $params['GuestControl'];
      try{
        $reserve->save();
        return ['res' => 'success','reservation'=>$reserve];
      }
      catch(Exception $e){
        return ['res' => 'failed','error'=>$e->getMessage()];
      }
    }

    public function prepareRoomInDB(Room $room) {
      $room->roomStatus = 1 ;
      $room->dep = '0';
      $room->Cleanup = 0;
      try {
        $room->save();
        $res = ['res'=>'success','room',$room];
        return $res;
      }
      catch (Exception $e) {
        $res = ['res'=>'failed','error',$e];
        return $res;
      }
    }

    public function reserveRoomInDB(Room $room , int $reservId) {
      $room->Cleanup = 0;
      $room->Laundry = 0;
      $room->RoomService = 0;
      $room->DND = 0;
      $room->Restaurant = 0;
      $room->RoomServiceText = '';
      $room->dep = '0';
      $room->Checkout = 0;
      $room->SOS = 0;
      $room->ReservationNumber = $reservId ;
      $room->roomStatus = 2 ;
      try{
        $room->save();
        $res = ['res' => 'success','room' => $room];
        return $res;
      }
      catch(Exception $e){
        $res = ['res'=>'failed','error' => $e->getMessage()];
        return $res;
      }
    }

    public function reserveSuiteRoomInDB(Room $room , int $reservId) {
      $room->Cleanup = 0;
      $room->Laundry = 0;
      $room->RoomService = 0;
      $room->DND = 0;
      $room->Restaurant = 0;
      $room->RoomServiceText = '';
      $room->dep = '0';
      $room->Checkout = 0;
      $room->SOS = 0;
      $room->ReservationNumber = $reservId ;
      $room->SuiteStatus = 2 ;
      $room->roomStatus = 2 ;
      try{
        $room->save();
        return ['res'=>'success','room'=>$room];
      }
      catch(Exception $e){
        return ['res'=>'failed','error'=>$e->getMessage()];
      }
    }

    public function reserveSuiteInDB(Suite $suite) {
      $suite->Status = 1 ;
      try{
        $suite->save();
        return ['res'=>'success','suite'=>$suite];
      }
      catch(Exception $e){
        echo $e->getMessage();
        return ['res'=>'failed','error'=>$e->getMessage()];
      }
    }

    public function checkOutRoomInDB(Room $room) {
      $time = intval(microtime(true) * 1000);
      try {
        $room->ReservationNumber = 0 ;
        $room->roomStatus = 3 ;
        $room->dep = "0" ;
        $room->Laundry = 0 ;
        $room->Cleanup = $time ;
        $room->SOS = 0 ;
        $room->DND = 0 ;
        $room->Restaurant = 0 ;
        $room->RoomService = 0 ;
        $room->Checkout = 0 ;
        if ($room->SuiteStatus == 2) {
          $room->SuiteStatus = 1 ;
          $suite = Suite::find($room->SuiteId);
          if ($suite != null) {
            $this->checkoutSuiteInDB($suite);
          }
        }
        $s = $room->save();
        if($s) {
          return ['res'=>'success','room'=>$room];
        }
        else {
          return ['res'=>'failed','error'=>'room not saved'];
        }
      }
      catch(Exception $e) {
        return ['res'=>'failed','error'=>$e->getMessage()];
      }
    }

    public function putRoomOutOfServiceInDB(Room $room) {
      $room->roomStatus = 4 ;
      $room->Cleanup = 0 ;
      $room->Laundry = 0 ;
      $room->RoomService = 0 ;
      $room->Checkout = 0 ;
      $room->SOS = 0 ;
      $room->DND = 0 ;
      $room->Restaurant = 0 ;
      return $room->save();
    }

    public function backRoomFromOutOfServiceInDB(Room $room) {
      $room->roomStatus = 1 ;
      return $room->save();
    }

    public function checkoutSuiteInDB(Suite $suite) {
      $suite->Status = 0 ;
      try{
        $suite->save();
        $this->checkoutSuiteInFirebase($suite);
        $res = ['res' => 'succes' , 'suite' => $suite];
        return $res;
      }
      catch(Exception $e) {
        $res = ['res' => 'failed' , 'error' => $e->getMessage()];
        return $res;
      }
    }

    public function closeReservation(Booking $b) {
      $b->Status = 0 ;
      return $b->save();
    }

    function checkIfProjectHasTermostate() {
      $room = Room::where('Thermostat',1)->first();
      if ($room) {
        return true;
      }
      else {
        return false;
      }
    }

    function checkIfProjectHasDoorSensor() {
      $room = Room::where('DoorSensor',1)->first();
      if ($room) {
        return true;
      }
      else {
        return false;
      }
    }

    function checkIfProjectRoomsHasControlScreens() {
      $room = Room::where('Status',1)->first();
      if ($room) {
        return true;
      }
      else {
        return false;
      }
    }

    private function reserveSingleRoom($request, $client)
    {
        $room = Room::where('RoomNumber', $request->room_number)->first();
        if (!$room) {
            return [
                'response' => response([
                    'result' => 'failed',
                    'code' => 404,
                    'error' => 'Room not found'
                ], 404),
                'randomNumber' => null
            ];
        }
        if ($room->roomStatus != 1) {
            switch ($room->roomStatus) {
                case 2:
                    $statusMessage = 'Room is already reserved';
                    break;
                case 3:
                    $statusMessage = 'Room needs cleaning';
                    break;
                case 4:
                    $statusMessage = 'Room is out of service';
                    break;
                default:
                    $statusMessage = 'Room is unavailable';
                    break;
            }
            return [
            'response' => response(['result' => 'failed','code' => 409,'error' => $statusMessage], 409),'randomNumber' => null
            ];
            
        }        
            $nights = Carbon::parse($request->start_date)->diffInDays(Carbon::parse($request->expire_date));
            $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $reservation = new Booking();
            $reservation->RoomNumber = $request->room_number;
            $reservation->ClientId = $client->id;
            $reservation->Status = 1;
            $reservation->RoomOrSuite = 1;
            $reservation->MultiRooms = 0;
            $reservation->AddRoomNumber = '0';
            $reservation->AddRoomId = 0;
            $reservation->StartDate = $request->start_date;
            $reservation->Nights = $nights;
            $reservation->EndDate = $request->expire_date;
            $reservation->Hotel = Tenant::id();
            $reservation->BuildingNo = $room->building_id;
            $reservation->Floor = $room->floor_id;
            $reservation->ClientFirstName = $request->first_name;
            $reservation->ClientLastName = $request->last_name;
            $reservation->IdType = 'ID';
            $reservation->IdNumber = 0;
            $reservation->Email = '';
            $reservation->MobileNumber = $client->Mobile;
            $reservation->Rating = 0;
            $reservation->password = password_hash($randomNumber, PASSWORD_DEFAULT);
            $reservation->GuestControl = 1;
            $reservation->save();
            
            $roomRes = $this->reserveRoomInDB($room,$reservation->id);
            if ($roomRes['res'] != 'success') {
              $error = $roomRes['error'];
              DB::rollback();
              return ['result'=>'failed','reservation'=>'','error'=>'error reserve room in database '.$error];
            }
            
            if($this->reserveRoomInFirebase($room,$reservation)) {
                DB::commit();
                $res = $this->sendConfermationSMSToClient($room,$reservation , $randomNumber);
                $res0 = $this->sendWhatsupOTP($randomNumber,$reservation->MobileNumber);
                return response(['result' => 'success','code' => 200,'reservation_id' => $reservation->id], 200);
            }
            else {
              DB::rollback();
              return ['result'=>'failed','reservation'=>'','error'=>'error reserving room in firebase'];
            }
    }

    private function reserveSuite($request, $client)
    {
        $suite = Suite::where('SuiteNumber', $request->room_number)->first();
        if (!$suite) {
            return [
            'response' => response(['result' => 'failed','code' => 404,'error' => 'Suite not found'], 404),'randomNumber' => null
            ];
        }
        if ($suite->Status == 1) {
            return [
            'response' => response(['result' => 'failed','code' => 409,'error' => 'Suite is already reserved'], 409),'randomNumber' => null
            ];
        }
        $rooms = Room::where('SuiteId', $suite->id)->get();
        foreach ($rooms as $room) {
            if ($room->roomStatus != 1) {
                switch ($room->roomStatus) {
                    case 2:
                        $statusMessage = 'Room ' . $room->RoomNumber . ' is already reserved';
                        break;
                    case 3:
                        $statusMessage = 'Room ' . $room->RoomNumber . ' needs cleaning';
                        break;
                    case 4:
                        $statusMessage = 'Room ' . $room->RoomNumber . ' out of service';
                        break;
                    default:
                        $statusMessage = 'Room ' . $room->RoomNumber . ' is unavailable';
                        break;
                }
                return [
                'response' => response(['result' => 'failed','code' => 409,'error' => $statusMessage], 409),'randomNumber' => null
                ];            
            }
        }    
        $nights = Carbon::parse($request->start_date)->diffInDays(Carbon::parse($request->expire_date));
        $randomNumber = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $reservation = new Booking();
        $reservation->RoomNumber = $suite->SuiteNumber;
        $reservation->ClientId = $client->id;
        $reservation->Status = 1;
        $reservation->RoomOrSuite = 2;
        $reservation->MultiRooms = 0;
        $reservation->AddRoomNumber = '0';
        $reservation->AddRoomId = 0;
        $reservation->StartDate = $request->start_date;
        $reservation->Nights = $nights;
        $reservation->EndDate = $request->expire_date;
        $reservation->Hotel = Tenant::id();
        $reservation->BuildingNo = $suite->BuildingId;
        $reservation->Floor = $suite->FloorId;
        $reservation->ClientFirstName = $request->first_name;
        $reservation->ClientLastName = $request->last_name;
        $reservation->IdType = 'ID';
        $reservation->IdNumber = 0;
        $reservation->Email = '';
        $reservation->MobileNumber = $client->Mobile;
        $reservation->Rating = 0;
        $reservation->password = password_hash($randomNumber, PASSWORD_DEFAULT);
        $reservation->GuestControl = 1;
        $reservation->save();
        
        $suiteRes = $this->reserveSuiteInDB($suite);
        if ($suiteRes['res'] == 'success') {
          if($this->reserveSuiteInFirebase($suite)){
            $res = $this->sendConfermationSMSToClient($rooms[0],$reservation,$randomNumber);
            $res0 = $this->sendWhatsupOTP($randomNumber,$reservation->MobileNumber);
            for ($i=0;$i<count($rooms);$i++) {
              $this->reserveSuiteRoomInDB($rooms[$i],$reservation->id);
              $this->reserveRoomInFirebase($rooms[$i],$reservation);
            }
            DB::commit();
            return ['result'=>'success','reservation'=>$reservation,'error'=>'','sms'=>$res];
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
}
