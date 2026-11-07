<?php

namespace App\Http\Controllers;

use App\Facades\Firebase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Serviceorder;
use App\Models\Serviceemployee;
use App\Models\Serverdevice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\Tenant;
use Exception;

use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomMessaging;
use App\Http\Controllers\Concerns\RoomStateInFirebase;

class RoomControl extends Controller
{
  use ReservationSupport, RoomMessaging, RoomStateInFirebase;

    public function getRoomId(Request $request) {

      $validator = Validator::make($request->all(),[
        'room_number' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
        return $result ;
      }
        $rooms = Room::where('RoomNumber',$request->input('room_number'))->get();
        if ($rooms == null || count($rooms) == 0) {
          $result = ['result'=>'failed', 'room' => null ,'error'=>'no sutch room number ' ];
          return $result;
        }
        if (count($rooms) > 1) {
          $result = ['result'=>'failed', 'room' => null ,'error'=>'many rooms has the same roomnumber ' ];
          return $result;
        }
        $room = Room::where('RoomNumber',$request->input('room_number'))->first();
        return $room->id;
    }

    public function setRoomOutOfService(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
        
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
          return ['result'=>'failed','room'=>'','error'=>'room id'.$request->input('room_id').' is unavailable'];
      }
      if ($room->roomStatus == 1 || $room->roomStatus == 3) {
        $oldClean = $room->Cleanup;
        $oldLau = $room->Laundry;
        $oldDnd = $room->DND;
        $oldChe = $room->Checkout;
        $oldRes = $room->Restaurant;
        $oldSos = $room->SOS;
        $oldReeoms = $room->RoomService;
        if ($this->putRoomOutOfServiceInDB($room)) {
            if ($this->setRoomOutOfServiceInFirebase($room)) {
              $result = ['result'=>'success','room '.$room->RoomNumber=>'out of service','error'=>''];
              return $result ;
            }
            else {
              $room->roomStatus = 1 ;
              $room->Cleanup = $oldClean;
              $room->Laundry = $oldLau;
              $room->DND = $oldDnd;
              $room->Checkout = $oldChe;
              $room->Restaurant = $oldRes;
              $room->SOS = $oldSos;
              $room->RoomService = $oldReeoms;
              $room->save();
              $result = ['result'=>'failed','room '.$room->RoomNumber=>'ready','error'=>'unable to set room out of service in Firebase'];
              return $result ;
            }
        }
        else {
          return ['result'=>'failed','room '.$room->RoomNumber=>'ready','error'=>'unable to set room out of service in DB'];
        }
      }
      else if ($room->roomStatus == 4) {
          if ($this->backRoomFromOutOfServiceInDB($room)) {
              if ($this->backRoomFromOutOfServiceInFirebase($room)) {
                  $result = ['result'=>'success','room '.$room->RoomNumber=>'ready','error'=>''];
                  return $result ;
              }
              else {
                $room->roomStatus = 4 ;
                $room->save();
                return ['result'=>'failed','room '.$room->RoomNumber=>'out of service','error'=>'unable to back room from out of service in Firebase'];
              }
          }
          else {
              return ['result'=>'failed','room '.$room->RoomNumber=>'out of service','error'=>'unable to back room from out of service in DB'];
          }
      }
      else {
        return ['result'=>'failed','room'=>'reserved','error'=>'room is reserved now'];
      }
  }

    public function setRoomOnlineOrOffline(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'status' => 'required|numeric'
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
          return ['result'=>'failed','room'=>'','error'=>'room id'.$request->input('room_id').' is unavailable'];
      }
      try{
          $room->online = $request->status;
          $room->save();
          $this->setRoomOnlineOrOfflineInFirebase($room,$request->status);
          return ['result'=>'success','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
  }

    public function setDoorOpenOrClosed(Request $request) {
      $validator = Validator::make($request->all(),[
        'door_status' => 'required|numeric',
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','interval'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectHasDoorSensor() == false) {
        return ['result' => 'failed' , 'status' =>'', 'error' => 'no doorsensor descovered in your project'];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
        return ['result'=>'failed','status'=>'','error'=>'room id is unavailable'];
      }
      try{
          $room->doorStatus = $request->door_status;
          $room->save();
          $this->setDoorOpenOrClosedInFirebase($room,$request->door_status);
          return ['result'=>'success','status'=>$request->door_status,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e->getMessage()];
      }
    }

    public function setPowerOnOrOff(Request $request) {
      $validator = Validator::make($request->all(),[
        'power_status' => 'required|numeric',
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','interval'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
        return ['result'=>'failed','status'=>'','error'=>'room id is unavailable'];
      }
      try{
          $room->powerStatus = $request->power_status;
          $room->save();
          $this->setPowerOnOrOffInFirebase($room,$request->power_status);
          return ['result'=>'success','status'=>$request->power_status,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e->getMessage()];
      }
    }

    public function setClientInOrOut(Request $request) {
      $validator = Validator::make($request->all(),[
        'status' => 'required|numeric',
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','interval'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
        return ['result'=>'failed','status'=>'','error'=>'room id is unavailable'];
      }
      try{
          $room->ClientIn = $request->status;
          $room->save();
          $this->setClientInOrOutInFirebase($room,$request->status);
          return ['result'=>'success','status'=>$request->status,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e->getMessage()];
      }
    }

    public function prepareRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'job_number' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
        return $result ;
      }
          $room = Room::find($request->input('room_id'));
          if ($room == null ) {
              $result = ['result'=>'failed', 'room' => null ,'error'=>'no such room id ' ];
              return $result;
          }
          if ($room->roomStatus != 3) {
            $s = '';
            if ($room->roomStatus == 1) {$s = 'ready';}else if ($room->roomStatus == 2){$s = 'reserved';}else if($room->roomStatus == 4){$s = 'out of service';} 
            return ['result'=>'failed', 'room status' =>$s ,'error'=>'room is not in unready mode ' ];
          }
          $user = Serviceemployee::where('jobNumber',$request->job_number)->get();
          if ($user == null) {
              return ['result'=>'failed','room'=>'','error'=>'jobnumber is unavailable'];
          }
          $res = $this->prepareRoomInDB($room);
          if ($res['res'] == 'success') {
            if ($this->prepareRoomInFirebase($room)) {
              $orders = Serviceorder::where('roomNumber',$room->RoomNumber)->get();
              if ($orders != null && count($orders) > 0) {
                  $time = intval(microtime(true) * 1000);
                for($i=0;$i<count($orders);$i++) {
                    $orders[$i]->responseDateTime = $time;
                    $orders[$i]->responseEmployee = $request->job_number;
                    $orders[$i]->status = 1 ;
                    $orders[$i]->save();
                }
              }
              return ['result'=>'success','room'=>$room,'error'=>null];
            }
            else {
              $time = intval(microtime(true) * 1000);
              $room->roomStatus = 3 ;
              $room->dep = 'Cleanup';
              $room->Cleanup = $time;
              $room->save();
              return ['result'=>'failed','room'=>$room,'error'=>'unable to prepare room in firebase'];
            }
          }
          else {
            $error = $res['error'];
            return ['result'=>'failed','room'=>$room,'error'=>$error];
          }
    }

    public function poweronRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>'','error'=>$validator->errors()];
      }
    $room = Room::find($request->input('room_id'));
    if ($room == null) {
      return ['result'=>'failed', 'room' =>'' ,'error'=>'no sutch room number ' ];
    }
    $devices = Serverdevice::all();
    if ($devices == null || count($devices) == 0) {
        return ['result'=>'failed', 'room' =>'' ,'error'=>'no control device'];
    }
        for ($i=0;$i<count($devices);$i++) {
            if ($devices[$i]->roomsIds == 'all') {
               $resp = $this->sendOrderToRoom($devices[$i]->token,'poweron',$room->RoomNumber);
               if ($resp['success'] == 1) {
                  return ['result'=>'success','error'=>''];
                }
                else {
                    $rere = $rr['results'];
                    $error = $rere[0]['error'];
                    return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                }
            }
            else {
                $found = $devices[$i]->rooms()->where('rooms.id',$room->id)->exists();
                if ($found) {
                    $resp = $this->sendOrderToRoom($devices[$i]->token,'poweron',$room->RoomNumber);
                   if ($resp['success'] == 1) {
                      return ['result'=>'success','error'=>''];
                    }
                    else {
                        $rere = $rr['results'];
                        $error = $rere[0]['error'];
                        return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                    }
                }
                else {
                    return ['result'=>'failed','error'=>'room has no control device'];
                }
            }
        }
    }

    public function powerByCardRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed', 'room' =>'' ,'error'=>'no sutch room number ' ];
      }
      $devices = Serverdevice::all();
    if ($devices == null || count($devices) == 0) {
        return ['result'=>'failed', 'room' =>'' ,'error'=>'no control device'];
    }
        for ($i=0;$i<count($devices);$i++) {
            if ($devices[$i]->roomsIds == 'all') {
               $resp = $this->sendOrderToRoom($devices[$i]->token,'bycard',$room->RoomNumber);
               if ($resp['success'] == 1) {
                  return ['result'=>'success','error'=>''];
                }
                else {
                    $rere = $resp['results'];
                    $error = $rere[0]['error'];
                    return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                }
            }
            else {
                $found = $devices[$i]->rooms()->where('rooms.id',$room->id)->exists();
                if ($found) {
                    $resp = $this->sendOrderToRoom($devices[$i]->token,'bycard',$room->RoomNumber);
                   if ($resp['success'] == 1) {
                      return ['result'=>'success','error'=>''];
                    }
                    else {
                        $rere = $resp['results'];
                        $error = $rere[0]['error'];
                        return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                    }
                }
                else {
                    return ['result'=>'failed','error'=>'room has no control device'];
                }
            }
        }
    }

    public function poweroffRoom(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed', 'room' =>'' ,'error'=>'no sutch room number ' ];
      }
      $devices = Serverdevice::all();
    if ($devices == null || count($devices) == 0) {
        return ['result'=>'failed', 'room' =>'' ,'error'=>'no control device'];
    }
        for ($i=0;$i<count($devices);$i++) {
            if ($devices[$i]->roomsIds == 'all') {
               $resp = $this->sendOrderToRoom($devices[$i]->token,'poweroff',$room->RoomNumber);
               if ($resp['success'] == 1) {
                  return ['result'=>'success','error'=>''];
                }
                else {
                    $rere = $rr['results'];
                    $error = $rere[0]['error'];
                    return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                }
            }
            else {
                $found = $devices[$i]->rooms()->where('rooms.id',$room->id)->exists();
                if ($found) {
                    $resp = $this->sendOrderToRoom($devices[$i]->token,'poweroff',$room->RoomNumber);
                   if ($resp['success'] == 1) {
                      return ['result'=>'success','error'=>''];
                    }
                    else {
                        $rere = $rr['results'];
                        $error = $rere[0]['error'];
                        return ['result'=>'failed','error'=>'sending order failed "'.$error.'"'];
                    }
                }
                else {
                    return ['result'=>'failed','error'=>'room has no control device'];
                }
            }
        }
    }

    public function sendMessageToRooms(Request $request) {
      $validator = Validator::make($request->all(),[
        'rooms_ids' => 'required',
        'message' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
      $roomsIds = $request->input('rooms_ids');
      $ids = explode('-',$roomsIds);
      if (count($ids) == 0) {
        return ['result'=>'failed','messages'=>0,'error'=>'rooms ids is in bad form please make sure to send it splited by - ex: 15-20-23'];
      }
        $message = $request->input('message');
        $results = array();
        for ($i=0;$i<count($ids);$i++) {
            $room = Room::find($ids[$i]);
            if ($room != null) {
              if ($room->roomStatus != 2) {
                $results += [$room->RoomNumber => 'room is not reserved'];
              }
              else {
                $b = Booking::find($room->ReservationNumber);
                if ($b != null) {
                  $message = str_replace(" *G "," ".$b->ClientFirstName." ".$b->ClientLastName." ",$message);
                }
                $r = $this->sendRoomMessage($room,'message',$message);
                $res = $r['success'];
                if ($res == 1) {
                  $results += [$room->RoomNumber => 'success'];
                }
                else {
                  $error = $r['results'][0]['error'];
                  $results += [$room->RoomNumber => 'failed " '.$error.' "'];
                }
              }
            }
            else {
              $results += ['room id '.$ids[$i] => 'this room id is invailed '];
            }
        }
      return $results;
    }

    //Set Room Available After Checkout Or After Out Of Service
    public function setRoomAvailableApi(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'room_number' => 'required|string',
            'jobNumber' => 'nullable|string'
        ]);
        if ($validation->fails()) {
            return response(['result' => 'failed','code'   => 422,'error'  => $validation->errors()], 422);
        }
        try {
            $room = Room::where('RoomNumber', $request->room_number)->first();
            if (!$room) {
                return response(['result' => 'failed','code'   => 404,'error'  => 'Room not found'], 404);
            }
            if ($room->roomStatus != 3) {
                $s = '';
                if ($room->roomStatus == 1) {$s = 'ready';}else if ($room->roomStatus == 2){$s = 'reserved';}else if($room->roomStatus == 4){$s = 'out of service';} 
                return ['result'=>'failed', 'room status' =>$s ,'error'=>'room is not in unready mode ' ];
              }
              // who made the room ready: an employee of the hotel. A caller that has none (the PMS) or names one that does not exist
              // is not refused: the orders are closed without a name (0) and it is written down
              $responder = 0;
              $jobNumber = $request->input('jobNumber');
              if ($jobNumber !== null && $jobNumber !== '') {
                  if (Serviceemployee::where('jobNumber', $jobNumber)->exists()) {
                      $responder = (int) $jobNumber;
                  }
                  else {
                      Log::warning('setRoomAvailableApi: no employee has the job number '.$jobNumber.' in hotel '.Tenant::id());
                  }
              }
              $res = $this->prepareRoomInDB($room);
              if ($res['res'] == 'success') {
                if ($this->prepareRoomInFirebase($room)) {
                  // only the orders that are still open are closed: the answers of the orders that were done before are history
                  $orders = Serviceorder::where('roomNumber',$room->RoomNumber)->where('status',0)->get();
                  if ($orders != null && count($orders) > 0) {
                      $time = intval(microtime(true) * 1000);
                    for($i=0;$i<count($orders);$i++) {
                        $orders[$i]->responseDateTime = $time;
                        $orders[$i]->responseEmployee = $responder;
                        $orders[$i]->status = 1 ;
                        $orders[$i]->save();
                    }
                  }
                  return ['result'=>'success','room'=>$room,'error'=>null];
                }
                else {
                  $time = intval(microtime(true) * 1000);
                  $room->roomStatus = 3 ;
                  $room->dep = 'Cleanup';
                  $room->Cleanup = $time;
                  $room->save();
                  return ['result'=>'failed','room'=>$room,'error'=>'unable to prepare room in firebase'];
                }
            }
            else {
                $error = $res['error'];
                return ['result'=>'failed','room'=>$room,'error'=>$error];
            }
            
            
        } catch (\Exception $e) {
            return response(['result' => 'failed','code'   => 500,'error'  => $e->getMessage()], 500);
        }
    }

    public function setRoomOutOfServiceApi(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'room_number' => 'required|string',
        ]);
        if ($validation->fails()) {
            return response(['result' => 'failed','code'   => 422,'error'  => $validation->errors()], 422);
        }
        try {
            $room = Room::where('RoomNumber', $request->room_number)->first();
            if (!$room) {
                return response(['result' => 'failed','code'   => 404,'error'  => 'Room not found'], 404);
            }
            if ($room->roomStatus == 1 || $room->roomStatus == 3) {
                $oldClean = $room->Cleanup;
                $oldLau = $room->Laundry;
                $oldDnd = $room->DND;
                $oldChe = $room->Checkout;
                $oldRes = $room->Restaurant;
                $oldSos = $room->SOS;
                $oldReeoms = $room->RoomService;
                if ($this->putRoomOutOfServiceInDB($room)) {
                    if ($this->setRoomOutOfServiceInFirebase($room)) {
                      $result = ['result'=>'success','room '.$room->RoomNumber=>'out of service','error'=>''];
                      return $result ;
                    }
                    else {
                      $room->roomStatus = 1 ;
                      $room->Cleanup = $oldClean;
                      $room->Laundry = $oldLau;
                      $room->DND = $oldDnd;
                      $room->Checkout = $oldChe;
                      $room->Restaurant = $oldRes;
                      $room->SOS = $oldSos;
                      $room->RoomService = $oldReeoms;
                      $room->save();
                      $result = ['result'=>'failed','room '.$room->RoomNumber=>'ready','error'=>'unable to set room out of service in Firebase'];
                      return $result ;
                    }
                }
                else {
                  return ['result'=>'failed','room '.$room->RoomNumber=>'ready','error'=>'unable to set room out of service in DB'];
                }
              }
              else if ($room->roomStatus == 4) {
                  if ($this->backRoomFromOutOfServiceInDB($room)) {
                      if ($this->backRoomFromOutOfServiceInFirebase($room)) {
                          $result = ['result'=>'success','room '.$room->RoomNumber=>'ready','error'=>''];
                          return $result ;
                      }
                      else {
                        $room->roomStatus = 4 ;
                        $room->save();
                        return ['result'=>'failed','room '.$room->RoomNumber=>'out of service','error'=>'unable to back room from out of service in Firebase'];
                      }
                  }
                  else {
                      return ['result'=>'failed','room '.$room->RoomNumber=>'out of service','error'=>'unable to back room from out of service in DB'];
                  }
              }
              else {
                return ['result'=>'failed','room'=>'reserved','error'=>'room is reserved now'];
              }
    
        } catch (\Exception $e) {
            return response(['result' => 'failed','code'   => 500,'error'  => $e->getMessage()], 500);
        }
    }
}
