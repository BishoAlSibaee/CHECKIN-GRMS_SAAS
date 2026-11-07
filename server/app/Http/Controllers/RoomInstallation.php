<?php

namespace App\Http\Controllers;

use Exception;
use Validator;
use Illuminate\Http\Request;
use App\Models\Room;

class RoomInstallation extends Controller
{
    public function modifyRoomPowerSwitchInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->PowerSwitch = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsPowerSwitchInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->PowerSwitch = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomDoorSensorInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->DoorSensor = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsDoorSensorInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->DoorSensor = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomMotionSensorInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->MotionSensor = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e->getMessage()];
      }
    }

    public function modifyRoomsMotionSensorInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->MotionSensor = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomThermostatInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->Thermostat = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsThermostatInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Thermostat = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomCurtainInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->CurtainSwitch = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsCurtainInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->CurtainSwitch = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomGatewayInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->ZBGateway = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsGatewayInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->ZBGateway = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomServiceSwitchInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->ServiceSwitch = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsServiceSwitchInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->ServiceSwitch = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomSwitch1Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->Switch1 = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch1Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch1 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomSwitch2Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->Switch2 = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch2Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch2 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomSwitch3Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->Switch3 = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch3Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch3 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomSwitch4Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      try{
          $room->Switch4 = $request->room_status;
          $room->save();
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch4Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch4 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch5Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch5 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch6Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch6 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch7Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch7 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsSwitch8Installed(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->Switch8 = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }

    public function modifyRoomsLockInstalled(Request $request) {
        $validator = validator::make($request->all(),[
        'room_ids' => 'required|string',
        'room_status' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $roomsArr = explode("-",$request->room_ids);
      if ($roomsArr == null) {
          return ['result'=>'failed','update'=>'','error'=>'room ids invailed'];
      }
      try{
          for ($i=0;$i<count($roomsArr);$i++) {
              $room = Room::find($roomsArr[$i]);
              if ($room != null) {
                $room->lock = $request->room_status;
                $room->save();
              }
          }
          return ['result'=>'success','update'=>$room,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','update'=>'','error'=>$e];
      }
    }
}
