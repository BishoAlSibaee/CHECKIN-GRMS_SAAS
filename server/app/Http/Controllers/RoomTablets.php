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
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;

class RoomTablets extends Controller
{
    public function loginRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
        return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      if ($room->Status == 1) {
          return ['result'=>'failed','error'=>'room is rigisted on other device'];
      }
      try {
          $room->Status = 1 ;
          $room->save();
          $arrRoom =['Status'=>1];
          $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          return ['result'=>'success','error'=>''];
        }
        catch(\Exception $e){
          return ['result'=>'failed','insertedRow'=>'','error'=>'error '.$e->getMessage()];
        }
    }

    public function logoutRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
        return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      try {
          $room->Status = 0 ;
          $room->save();
          $arrRoom =['Status'=>0];
          $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          return ['result'=>'success','error'=>''];
        }
        catch(\Exception $e){
          return ['result'=>'failed','insertedRow'=>'','error'=>'error '.$e->getMessage()];
        }
    }

    // Reception gives the tablet of a room a pair of tokens by hand (the old ones stop working). They are shown once.
    public function issueRoomToken(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric|tenant_exists:rooms,id',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      $pair = app(TokenService::class)->issueRoomToken($room);
      $room->forceFill(['paired_at' => now()])->save();
      return ['result'=>'success','room_id'=>$room->id,'error'=>''] + $pair;
    }

    // The tablet of a room is added for the first time: it proves it with the enrollment secret of the hotel and gets
    // its tokens. A room that is paired already is refused (reception frees it with unpairRoom).
    public function pairRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'enrollment_secret' => 'required|string',
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','error'=>$validator->errors()],422);
      }
      $room = Room::find($request->room_id);
      if (!Tenant::hotel()->checkEnrollmentSecret($request->enrollment_secret) || $room == null) {
        Log::channel('token_audit')->warning('pairing refused', ['room_id'=>$request->room_id,'ip'=>$request->ip(),'hotel'=>Tenant::hotel()->slug]);
        return response(['result'=>'failed','error'=>'pairing refused'],403);
      }
      if ($room->paired_at !== null) {
        return response(['result'=>'failed','error'=>'this room is paired already, reception must unpair it first'],409);
      }
      $pair = app(TokenService::class)->issueRoomToken($room);
      $room->forceFill(['paired_at' => now()])->save();
      return ['result'=>'success','room_id'=>$room->id,'error'=>''] + $pair;
    }

    // The tablet swaps its refresh token (in my_token, refresh_token or as Bearer) for a new pair, before the old one ends.
    public function refreshRoomToken(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','error'=>$validator->errors()],422);
      }
      $plain = $request->bearerToken() ?: ($request->input('refresh_token') ?: $request->input('my_token'));
      [$pair, $why] = app(TokenService::class)->refreshTokens($plain, 'room', (int) $request->room_id);
      if ($pair === null) {
        Log::channel('token_audit')->warning('room token refresh '.$why, ['room_id'=>$request->room_id,'ip'=>$request->ip(),'hotel'=>Tenant::hotel()->slug]);
        return response(['result'=>'failed','error'=>'a valid refresh token is required'],$why === 'another room' ? 403 : 401);
      }
      return ['result'=>'success','room_id'=>(int) $request->room_id,'error'=>''] + $pair;
    }

    // Reception frees a room (a tablet that was replaced or stolen): its tokens end and it can be paired again.
    public function unpairRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric|tenant_exists:rooms,id',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      app(TokenService::class)->revokeAll($room);
      $room->forceFill(['paired_at' => null])->save();
      return ['result'=>'success','room_id'=>$room->id,'error'=>''];
    }

    public function modifyRoomFirebaseToken(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'token' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->token = $request->token;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }
}
