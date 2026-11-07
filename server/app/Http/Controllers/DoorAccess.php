<?php

namespace App\Http\Controllers;

use Exception;
use App\Services\TuyaService;
use Validator;
use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\Client;
use App\Models\Doorsopen;
use App\Models\HotelIntegration;
use App\Support\Tenant;
use Illuminate\Support\Facades\Log;
use App\Models\Serviceemployee;
use App\Models\Parking;
use Illuminate\Support\Facades\Http;

class DoorAccess extends Controller
{
    public function addClientDoorOpen(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      try {
      $open = new Doorsopen();
      $open->EmpID = 0;
      $open->JNum = 0;
      $open->Name = 'client';
      $open->Department = 'client';
      $open->Room = $room->RoomNumber;
      $open->Date = date("Y-m-d");
      $open->Time = date("h:i");
      $open->save();
      return ['result'=>'success','error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
    }

    public function addClientDoorOpenRecord(Request $request) {
        $validator = validator::make($request->all(),[
            'room_id' => 'required|numeric|tenant_exists:rooms,id',
            'client_id' => 'required|numeric|tenant_exists:clients,id'
        ]);
          if ($validator->fails())  {
            return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
          }
        $room = Room::find($request->room_id);
        $client = Client::find($request->client_id);
        $date = date('Y-m-d');
        $time = date("H:i:s");
        $open = new Doorsopen();
        $open->EmpID = 0;
        $open->JNum = 0;
        $open->Name = $client->FirstName . " ".$client->LastName;
        $open->Department = "client";
        $open->Room = $room->RoomNumber;
        $open->Date = $date;
        $open->Time = $time;
        $open->save();
        return ['result' => 'success', 'code' => 1, 'record' => $open];
    }

    public function addClientParkingOpenRecord(Request $request) {
        $validator = validator::make($request->all(),[
            'parking_id' => 'required|numeric|tenant_exists:rooms,id',
            'client_id' => 'required|numeric|tenant_exists:clients,id'
        ]);
          if ($validator->fails())  {
            return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
          }
        $parking = Parking::find($request->parking_id);
        $client = Client::find($request->client_id);
        $date = date('Y-m-d');
        $time = date("H:i:s");
        $open = new Doorsopen();
        $open->EmpID = 0;
        $open->JNum = 0;
        $open->Name = $client->FirstName . " ".$client->LastName;
        $open->Department = "client";
        $open->Type = "Parking";
        $open->Room = $parking->number;
        $open->Date = $date;
        $open->Time = $time;
        $open->save();
        return ['result' => 'success', 'code' => 1, 'record' => $open];
    }

    public function addClientDoorOpenAndOpen(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'tuya_client_id'=> 'required_with:tuya_client_secret',
        'tuya_client_secret' => 'required_with:tuya_client_id'
      ]);
    $lockUrl = '/v1.0/token?grant_type=1';
    $tokenUrl = app(TuyaService::class)->baseUrl().'/v1.0/token?grant_type=1';
    $stringToSign = "GET" . "\n" . "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855" . "\n" ."\n". $lockUrl ;
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      try {
          $open = new Doorsopen();
          $open->EmpID = 0;
          $open->JNum = 0;
          $open->Name = 'client';
          $open->Department = 'client';
          $open->Room = $room->RoomNumber;
          $open->Date = date("Y-m-d");
          $open->Time = date("h:i");
          $open->save();
          if (!$request->filled('tuya_client_id')) {
              // the server signs with the Tuya account of the hotel
              $answer = app(TuyaService::class)->request('GET', $lockUrl);
              return $answer ?? ['result'=>'failed','error'=>'the door lock service is not available'];
          }
          $time = intval(microtime(true) * 1000);
          $sign = $request->tuya_client_id.$time.$stringToSign;
          $s = strtoupper(hash_hmac("sha256",$sign ,$request->tuya_client_secret));
          $resp = Http::get($tokenUrl,['client_id'=>$request->tuya_client_id,'t'=>$time,'sign_method'=>'HMAC-SHA256','sign'=>$s]);
          
          return $resp ; //['result'=>'success','token'=>$resp,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
      
    }

    public function addUserDoorOpen(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'user_id' => 'required|numeric'
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      $user = Serviceemployee::find($request->user_id);
      if ($user == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '. $request->user_id .' is unavailable'];
      }
      try {
      $open = new Doorsopen();
      $open->EmpID = $user->id;
      $open->JNum = $user->jobNumber;
      $open->Name = $user->name;
      $open->Department = $user->department;
      $open->Room = $room->RoomNumber;
      $open->Date = date("Y-m-d");
      $open->Time = date("h:i");
      $open->save();
      return ['result'=>'success','error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
      
    }

    public function hmacSha265(Request $request) {
        $validator = validator::make($request->all(),[
        'value' => 'required',
        'key' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      
      $res = strtoupper(hash_hmac('sha256', $request->value, $request->key,false));
      return $res;
    }

    // The three calls below talk to the Tuya cloud with the account of the hotel. An app does not need
    // to sign them: leave out "signed" / "sign" and the server signs with the secret it keeps.
    // Old apps that sign themselves can still send their signature, it is passed on as it is.
    public function getTuyaToken(Request $request) {
        $validator = validator::make($request->all(),[
            'signed' => 'required_with:time',
            'time' => 'required_with:signed'
        ]);
        if ($validator->fails())  {
            return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
        }
        $tuya = app(TuyaService::class);
        $path = '/v1.0/token?grant_type=1';
        if ($request->filled('signed')) {
            $response = $tuya->forward('GET', $path, ['t' => $request->time, 'sign_method' => 'HMAC-SHA256', 'sign' => $request->signed]);
        }
        else {
            $response = $tuya->request('GET', $path);
        }
        return $response ?? ['result'=>'failed','error'=>'the door lock service is not available'];
    }

    public function getTuyaTicket(Request $request) {
        $validator = validator::make($request->all(),[
            'signed' => 'required_with:time',
            'time' => 'required_with:signed',
            'token'=>'required',
            'device_id' => 'required'
        ]);
        if ($validator->fails())  {
            return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
        }
        $tuya = app(TuyaService::class);
        $path = '/v1.0/devices/'.rawurlencode($request->device_id).'/door-lock/password-ticket';
        if ($request->filled('signed')) {
            $response = $tuya->forward('POST', $path, ['t' => $request->time, 'sign_method' => 'HMAC-SHA256', 'sign' => $request->signed, 'access_token' => $request->token]);
        }
        else {
            $response = $tuya->request('POST', $path, null, $request->token);
        }
        return $response ?? ['result'=>'failed','error'=>'the door lock service is not available'];
    }

    public function unlockWithoutPassword(Request $request) {
        $validator = validator::make($request->all(),[
            'sign' => 'required_with:time',
            'time' => 'required_with:sign',
            'token'=>'required',
            'device_id' => 'required',
            'ticket_id' => 'required'
        ]);
        if ($validator->fails())  {
            return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
        }
        $tuya = app(TuyaService::class);
        $path = '/v1.0/devices/'.rawurlencode($request->device_id).'/door-lock/password-free/open-door';
        $body = ['ticket_id' => $request->ticket_id];
        if ($request->filled('sign')) {
            $response = $tuya->forward('POST', $path, ['t' => $request->time, 'sign_method' => 'HMAC-SHA256', 'sign' => $request->sign, 'access_token' => $request->token], $body);
        }
        else {
            $response = $tuya->request('POST', $path, $body, $request->token);
        }
        return $response ?? ['result'=>'failed','error'=>'the door lock service is not available'];
    }

    // The account of the smart home cloud of the hotel, for the app that has to log in to it (the Tuya SDK of a control device, the app that programs the devices).
    // Only a paired control device, or a member of the staff of Admin or Installer, gets it; every time is written down.
    public function getSmartHomeAccount(Request $request) {
        $integration = HotelIntegration::where('hotel_id', Tenant::id())->first();
        $who = $request->attributes->get('device') ? 'device '.$request->attributes->get('device')->id : 'staff '.optional($request->attributes->get('staff'))->id;
        Log::channel('token_audit')->info('smart home account given', ['to' => $who, 'hotel' => Tenant::hotel()->slug, 'ip' => $request->ip()]);
        if ($integration === null || !$integration->smart_user || !$integration->smart_password) {
          return ['result'=>'failed','error'=>'the smart home account of this hotel is not set up'];
        }
        return [
          'result' => 'success',
          'smart_user' => $integration->smart_user,
          'smart_password' => $integration->smart_password,
          'lock_user' => $integration->lock_user,
          'lock_password' => $integration->lock_password,
          'error' => '',
        ];
    }

    // Opens the door of a room. The server asks the lock service with the account of the hotel (nothing is signed by the app), checks that the caller
    // may work on the room (a device: its rooms; staff: the rooms of the employee) and writes it down in the doors that were opened.
    public function unlockRoomDoor(Request $request) {
        $validator = validator::make($request->all(),[
          'room_id' => 'required|numeric',
        ]);
        if ($validator->fails())  {
          return response(['result'=>'failed','error'=>$validator->errors()],422);
        }
        $room = Room::find($request->room_id);
        if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
        }
        $employee = $request->attributes->get('staff');
        if ($employee !== null && $employee->control !== 'all' && !in_array((string) $room->RoomNumber, explode('-', (string) $employee->control), true)) {
          return response(['result'=>'failed','error'=>'this employee is not allowed in this room'],403);
        }
        if (!$room->LockName) {
          return ['result'=>'failed','error'=>'the room has no door lock'];
        }

        $tuya = app(TuyaService::class);
        $answer = json_decode((string) $tuya->request('GET', '/v1.0/token?grant_type=1'), true);
        $access = $answer['result']['access_token'] ?? null;
        if (!($answer['success'] ?? false) || !$access) {
          return ['result'=>'failed','error'=>'the door lock service did not answer'];
        }
        $lock = rawurlencode($room->LockName);
        $ticket = json_decode((string) $tuya->request('POST', '/v1.0/devices/'.$lock.'/door-lock/password-ticket', null, $access), true);
        if (!($ticket['success'] ?? false) || empty($ticket['result']['ticket_id'])) {
          return ['result'=>'failed','error'=>'the lock gave no ticket: '.($ticket['msg'] ?? 'no answer')];
        }
        $opened = json_decode((string) $tuya->request('POST', '/v1.0/devices/'.$lock.'/door-lock/password-free/open-door', ['ticket_id' => $ticket['result']['ticket_id']], $access), true);
        if (!($opened['success'] ?? false)) {
          return ['result'=>'failed','error'=>'the lock did not open: '.($opened['msg'] ?? 'no answer')];
        }

        $open = new Doorsopen();
        $open->EmpID = $employee ? $employee->id : 0;
        $open->JNum = $employee ? $employee->jobNumber : 0;
        $open->Name = $employee ? $employee->name : 'control device';
        $open->Department = $employee ? $employee->department : 'device';
        $open->Room = $room->RoomNumber;
        $open->Date = date("Y-m-d");
        $open->Time = date("h:i");
        $open->save();
        return ['result'=>'success','error'=>''];
    }
}
