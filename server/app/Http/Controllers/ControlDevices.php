<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Support\Facades\Log;
use IlluminateSupportFacadesog;
use App\Services\TokenService;
use App\Facades\Firebase;
use App\Support\Tenant;
use Validator;
use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\Serverdevice;

use App\Http\Controllers\Concerns\ControlDeviceFirebase;

class ControlDevices extends Controller
{
  use ControlDeviceFirebase;

    // The first ten numbers keep the old names (they are in Firebase and in the paired devices); after them: Device11, Device12...
    const ORDINALS = [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Forth', 5 => 'Fifth', 6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth'];

    public static function deviceName(int $number): string
    {
      return self::ORDINALS[$number] ?? 'Device'.$number;
    }

    // the number a name stands for (null: a name that is not made by this numbering)
    public static function deviceNumber(string $name): ?int
    {
      $n = array_search($name, self::ORDINALS, true);
      if ($n !== false) {
        return (int) $n;
      }
      return preg_match('/^Device([1-9][0-9]*)$/', $name, $m) ? (int) $m[1] : null;
    }

    // the smallest number that no control device of the hotel has: a deleted device's number is given again before a new number is opened
    public static function nextDeviceNumber(iterable $names): int
    {
      $used = [];
      foreach ($names as $name) {
        $n = self::deviceNumber((string) $name);
        if ($n !== null) { $used[$n] = true; }
      }
      $n = 1;
      while (isset($used[$n])) { $n++; }
      return $n;
    }

    public function addControlDevice() {
      $device = new Serverdevice;
      $device->name = self::deviceName(self::nextDeviceNumber(Serverdevice::pluck('name')));
      $device->roomsIds = "all";
      $device->status = 1;
      $device->token = "";
      try{
          $device->save();
          $this->addControlDeviceToFirebase($device);
          // shown once: the device keeps it and sends it as my_token in every request
          $pair = app(TokenService::class)->issueDeviceToken($device);
          $device->forceFill(['paired_at' => now()])->save();
          return ['result'=>'success','device'=>$device,'device_token'=>$pair['token'],'error'=>''] + $pair;
      }catch(Exception $e){
          return ['result'=>'failed','device'=>'','error'=>$e];
      }
    }

    public function deleteControlDevice(Request $request) {
        $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
          return ['result'=>'failed','error'=>'device id is unavailable'];
      }
      try{
          app(TokenService::class)->revokeAll($device);
          $device->delete();
          $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/ServerDevices/'.$device->name.'.json');
          return ['result'=>'success','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','delete'=>'','error'=>$e];
      }
    }

    // Reception gives a control device a new token (the old one stops working). The new one is shown once.
    public function resetControlDeviceToken(Request $request) {
      $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric|tenant_exists:serverdevices,id',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      $pair = app(TokenService::class)->issueDeviceToken($device);
      $device->forceFill(['paired_at' => now()])->save();
      return ['result'=>'success','device_id'=>$device->id,'device_token'=>$pair['token'],'error'=>''] + $pair;
    }

    // A control device is added for the first time: it proves it with the enrollment secret of the hotel and gets its
    // tokens. A device that is paired already is refused (reception frees it with unpairControlDevice).
    public function pairControlDevice(Request $request) {
      $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
        'enrollment_secret' => 'required|string',
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','error'=>$validator->errors()],422);
      }
      $device = Serverdevice::find($request->device_id);
      if (!Tenant::hotel()->checkEnrollmentSecret($request->enrollment_secret) || $device == null) {
        Log::channel('token_audit')->warning('pairing refused', ['device_id'=>$request->device_id,'ip'=>$request->ip(),'hotel'=>Tenant::hotel()->slug]);
        return response(['result'=>'failed','error'=>'pairing refused'],403);
      }
      if ($device->paired_at !== null) {
        return response(['result'=>'failed','error'=>'this device is paired already, reception must unpair it first'],409);
      }
      $pair = app(TokenService::class)->issueDeviceToken($device);
      $device->forceFill(['paired_at' => now()])->save();
      return ['result'=>'success','device_id'=>$device->id,'device_token'=>$pair['token'],'error'=>''] + $pair;
    }

    // The control device swaps its refresh token (in my_token, refresh_token or as Bearer) for a new pair, before the old one ends.
    public function refreshControlDeviceToken(Request $request) {
      $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','error'=>$validator->errors()],422);
      }
      $plain = $request->bearerToken() ?: ($request->input('refresh_token') ?: $request->input('my_token'));
      [$pair, $why] = app(TokenService::class)->refreshTokens($plain, 'device', (int) $request->device_id);
      if ($pair === null) {
        Log::channel('token_audit')->warning('device token refresh '.$why, ['device_id'=>$request->device_id,'ip'=>$request->ip(),'hotel'=>Tenant::hotel()->slug]);
        return response(['result'=>'failed','error'=>'a valid refresh token is required'],$why === 'another device' ? 403 : 401);
      }
      return ['result'=>'success','device_id'=>(int) $request->device_id,'device_token'=>$pair['token'],'error'=>''] + $pair;
    }

    // Reception frees a control device (replaced or stolen): its tokens end and it can be paired again.
    public function unpairControlDevice(Request $request) {
      $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric|tenant_exists:serverdevices,id',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      app(TokenService::class)->revokeAll($device);
      $device->forceFill(['paired_at' => null])->save();
      return ['result'=>'success','device_id'=>$device->id,'error'=>''];
    }

    public function getRoomsForControllDevice(Request $request) {
       $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','rooms'=>'','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
          return ['result'=>'failed','rooms'=>'','error'=>'device id is unavailable'];
      }
      if ($device->roomsIds == "all") {
          $rooms = Room::all();
          return ['result'=>'success','rooms'=>$rooms,'error'=>''];
      }
      else {
          $rooms = Room::whereHas('serverdevices',function($q) use ($device) {
              $q->where('serverdevices.id',$device->id);
          })->orderBy('id')->get()->all();
          if (count($rooms) > 0) {
              return ['result'=>'success','rooms'=>$rooms,'error'=>''];
          }
          else {
              return ['result'=>'failed','rooms'=>'','error'=>'no rooms'];
          }
      }
      
      
    }

    public function getServerDevices(Request $request) {
      return Serverdevice::all();
    }

    public function getServerDeviceById(Request $request) {
      $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric|tenant_exists:serverdevices,id',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      return Serverdevice::find($request->device_id);
    }

    public function modifyServerDeviceActive(Request $request) {
        $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
        'new_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','status'=>'','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
          return ['result'=>'failed','status'=>'','error'=>'device id invailed'];
      }
      $device->status = $request->new_status ;
      try{
          $device->save();
          return ['result'=>'success','status'=>$device,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e];
      }
    }

    public function modifyServerDeviceRooms(Request $request) {
        $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
        'new_rooms' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','status'=>'','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
          return ['result'=>'failed','status'=>'','error'=>'device id invailed'];
      }
      $device->roomsIds = $request->new_rooms ;
      try{
          $device->save();
          $this->modifyControlDeviceRoomsFirebase($device,$request->new_rooms);
          return ['result'=>'success','status'=>$device,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e->getMessage()];
      }
    }

    public function modifyServerDeviceFirebaseToken(Request $request) {
        $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
        'token' => 'required|string',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','status'=>'','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
          return ['result'=>'failed','status'=>'','error'=>'device id invailed'];
      }
      $device->token = $request->token ;
      try{
          $device->save();
          $this->modifyControlDeviceFirebaseToken($device,$request->token);
          return ['result'=>'success','status'=>$device,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e];
      }
    }

    public function modifyServerDeviceFirebaseStatus(Request $request) {
        $validator = validator::make($request->all(),[
        'device_id' => 'required|numeric',
        'status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','status'=>'','error'=>$validator->errors()];
      }
      $device = Serverdevice::find($request->device_id);
      if ($device == null) {
         return ['result'=>'failed','status'=>'','error'=>'device id invailed'];
      }
      $device->status = $request->status ;
      try{
          $device->save();
          $this->modifyControlDeviceFirebaseStatus($device,$request->status);
          return ['result'=>'success','status'=>$device,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','status'=>'','error'=>$e];
      }
    }

    // The Firebase token of a control device (renewed every hour like the others): it carries the hotel and the name of the device. A control device is a
    // phone of the hotel that runs the controller: the rules let it work on the nodes of its hotel (commands, states, rooms), not on another hotel.
    public function deviceFirebaseToken(Request $request) {
        $device = $request->attributes->get('device');
        $hotel = Tenant::hotel();
        if ($device === null) {
          return response(['result'=>'failed','error'=>'a valid token is required'],401);
        }
        $seconds = 3600;
        $token = app(\App\Services\GoogleServiceAccount::class)->customToken(
          'device-'.$hotel->id.'-'.$device->id,
          ['kind' => 'device', 'hotel' => $hotel->firebase_prefix, 'name' => (string) $device->name, 'until' => (time() + $seconds) * 1000],
          $seconds
        );
        if ($token === null) {
          return response(['result'=>'failed','error'=>'the database service is not set up on the server'],503);
        }
        return ['result'=>'success','token'=>$token,'expires_in'=>$seconds,'hotel'=>$hotel->firebase_prefix,'error'=>''];
    }
}
