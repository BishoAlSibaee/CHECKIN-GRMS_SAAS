<?php

namespace App\Http\Controllers;

use App\Facades\Firebase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Serviceorder;
use App\Models\Serviceemployee;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Concerns\RoomStateInFirebase;
use App\Http\Controllers\Concerns\ServiceOrderSupport;

class ServiceOrders extends Controller
{
  use RoomStateInFirebase, ServiceOrderSupport;

    public function addCleanupOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
        $room = Room::find($request->room_id);
        if ($room == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room id is un exsists'];
        }
        if ($room->roomStatus != 2) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved'];
        }
        if ($room->ReservationNumber == 0) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
        }
        $b = Booking::find($room->ReservationNumber);
        if ($b == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
        }
        $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Cleanup')->where('status',0)->first();
        if ($oldOrder != null ) {
            $room->Cleanup = $oldOrder->dateTime;
            $room->save();
            $arrRoom = [
              'dep'=> 'Cleanup',
              'Cleanup'=> $oldOrder->dateTime
            ];
            Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
            $ddd = $this->sendNotificationToServiceUsers('Cleanup',$room);
            return ['result'=>'success','order'=>$oldOrder,'error'=>'cleanup order already exists and notified again','notification'=>$ddd];
        }
        $time = intval(microtime(true) * 1000);
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Cleanup','time'=>$time,'orderText'=>''];
        $addRes = $this->addServiceOrder($orderPars);
        return $addRes;
        if ($addRes['result'] == 'failed') {
          $result = ['result'=>'failed','order'=>null,'error'=>'unable to insert order to db '];
          return $result ;
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'Cleanup';
        $room->Cleanup = $time;
        if($room->save()) {
          $arrRoom = [
            'dep'=> 'Cleanup',
            'Cleanup'=> $time
          ];
        $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        $ddd = $this->sendNotificationToServiceUsers('Cleanup',$room);
        return ['result'=>'success','cleanup order'=>$order,'error'=>$ddd];
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
      
    }

    public function addSOSOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
        $room = Room::find( $request->input('room_id'));
        if ($room == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room id is un exsists'];
        }
        if ($room->roomStatus != 2) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved'];
        }
        if ($room->ReservationNumber == 0) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
        }
        $b = Booking::find($room->ReservationNumber);
        if ($b == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
        }
        $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','SOS')->where('status',0)->first();
        if ($oldOrder != null ) {
            $room->SOS = $oldOrder->dateTime;
            $room->save();
            $arrRoom = [
              'dep'=> 'SOS',
              'SOS'=> $oldOrder->dateTime
            ];
            $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
            if ($response->successful()) {
              $this->sendNotificationToServiceUsers('SOS',$room);
            }
            return ['result'=>'success','order'=>$oldOrder,'error'=>'cleanup order already exists and notified again'];
        }
        $time = intval(microtime(true) * 1000);
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'SOS','time'=>$time,'orderText'=>''];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          $result = ['result'=>'failed','order'=>null,'error'=>'unable to insert order to db '];
          return $result ;
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'SOS';
        $room->SOS = $time;
        if($room->save()) {
          $arrRoom = [
            'dep'=> 'SOS',
            'SOS'=> $time
          ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          if ($response->successful()) {
            $this->sendNotificationToServiceUsers('SOS',$room);
            return ['result'=>'success','cleanup order'=>$order,'error'=>null];
          }
          else {
            $room->dep = $oldDep;
            $room->Cleanup = 0;
            $room->save();
            $order->delete();
            return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
          }
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
      
    }

    public function addCleanupOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
        return DB::transaction(function () use ($request) {
        $room = Room::lockForUpdate()->find( $request->input('room_id'));
        if ($room == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room id is un exsists'];
        }
        if ($room->roomStatus != 2) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved'];
        }
        if ($room->ReservationNumber == 0) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
        }
        $b = Booking::find($room->ReservationNumber);
        if ($b == null) {
          return ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
        }
        $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Cleanup')->where('status',0)->first();
        if ($oldOrder != null ) {
            $room->Cleanup = $oldOrder->dateTime;
            $room->save();
            $this->sendNotificationToServiceUsers('Cleanup',$room);
            return ['result'=>'success','order'=>$oldOrder,'error'=>'cleanup order already exists and notified again '];
        }
        $time = intval(microtime(true) * 1000);
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Cleanup','time'=>$time,'orderText'=>''];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          $result = ['result'=>'failed','order'=>null,'error'=>'unable to insert order to db '];
          return $result ;
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'Cleanup';
        $room->Cleanup = $time;
        if($room->save()) {
            $this->sendNotificationToServiceUsers('Cleanup',$room);
            return ['result'=>'success','cleanup order'=>$order,'error'=>null];
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
      });
    }

    public function addLaundryOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      date_default_timezone_set('Asia/Riyadh');

      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room id is un exsists'];
        return $result ;
      }
      if ($room->roomStatus != 2) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved'];
        return $result ;
      }
      if ($room->ReservationNumber == 0) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
        return $result ;
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
        return $result ;
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Laundry')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->Laundry = $oldOrder->dateTime;
        $room->save();
        $arrRoom = [
          'dep'=> 'Laundry',
          'Laundry'=> $oldOrder->dateTime
        ];
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        if ($response->successful()) {
          $this->sendNotificationToServiceUsers('Laundry',$room);
        }
        return ['result'=>'success','order'=>$oldOrder,'error'=>'laundry order already exists and notified again'];
      }
        $time = intval(microtime(true) * 1000);
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Laundry','time'=>$time,'orderText'=>''];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          return ['result'=>'failed','order'=>'','error'=>'unable to insert order to db '];
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'Laundry';
        $room->Laundry = $time;
        if($room->save()) {
          $arrRoom = [
            'dep'=> 'Laundry',
            'Laundry'=> $time
          ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          if ($response->successful()) {
            $this->sendNotificationToServiceUsers('Laundry',$room);
            return ['result'=>'success','laundry order'=>$order,'error'=>''];
          }
          else {
            $room->dep = $oldDep;
            $room->Laundry = 0;
            $room->save();
            $order->delete();
            return ['result'=>'failed','order'=>'','error'=>'error saving updates to room in db'];
          }
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
    }

    public function addLaundryOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','room'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      date_default_timezone_set('Asia/Riyadh');
      return DB::transaction(function () use ($request) {
      $room = Room::lockForUpdate()->find( $request->input('room_id'));
      if ($room == null) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room id is un exsists'];
        return $result ;
      }
      if ($room->roomStatus != 2) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved'];
        return $result ;
      }
      if ($room->ReservationNumber == 0) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
        return $result ;
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
        return $result ;
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Laundry')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->Laundry = $oldOrder->dateTime;
        $room->save();
        $this->sendNotificationToServiceUsers('Laundry',$room);
        return ['result'=>'success','order'=>$oldOrder,'error'=>'laundry order already exists and notified again'];
      }
        $time = intval(microtime(true) * 1000);
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Laundry','time'=>$time,'orderText'=>''];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          return ['result'=>'failed','order'=>'','error'=>'unable to insert order to db '];
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'Laundry';
        $room->Laundry = $time;
        if($room->save()) {
           $this->sendNotificationToServiceUsers('Laundry',$room);
        return ['result'=>'success','laundry order'=>$order,'error'=>''];
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
      });
    }

    public function addRoomServiceOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
        'order' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved'];
      }
      if ($room->ReservationNumber == 0) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','RoomService')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->RoomServiceText = $oldOrder->orderText;
        $room->RoomService = $oldOrder->dateTime;
        $room->save();
        $arrRoom = [
          'dep'=> 'RoomService',
          'RoomService'=> $oldOrder->dateTime,
          'RoomServiceText'=> $oldOrder->orderText
        ];
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        if ($response->successful()) {
          $this->sendNotificationToServiceUsers('RoomService',$room);
        }
        return ['result'=>'success','order'=>$oldOrder,'error'=>'room service order already exists and notified again'];
      }
        $time = intval(microtime(true) * 1000);
        $orderText = $request->input('order');
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'RoomService','time'=>$time,'orderText'=>$orderText];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          return ['result'=>'failed','order'=>null,'error'=>'unable to insert order to db '];
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'RoomService';
        $room->RoomService = $time;
        $room->RoomServiceText = $orderText;
        if($room->save()) {
          $arrRoom = [
            'dep'=> 'RoomService',
            'RoomService'=> $time,
            'RoomServiceText'=> $orderText
          ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          if ($response->successful()) {
            $this->sendNotificationToServiceUsers('RoomService',$room);
            return ['result'=>'success','room service order'=>$order,'error'=>null];
          }
          else {
            $room->dep = $oldDep;
            $room->RoomService = 0;
            $room->save();
            $order->delete();
            return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
          }
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
    }

    public function addRoomServiceOrderRoomDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
        'order' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved'];
      }
      if ($room->ReservationNumber == 0) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','RoomService')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->RoomServiceText = $oldOrder->orderText;
        $room->RoomService = $oldOrder->dateTime;
        $room->save();
        // $arrRoom = [
        //   'dep'=> 'RoomService',
        //   'RoomService'=> $oldOrder->dateTime,
        //   'RoomServiceText'=> $oldOrder->orderText
        // ];
        // $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
         $this->sendNotificationToServiceUsers('RoomService',$room);
        return ['result'=>'success','order'=>$oldOrder,'error'=>'room service order already exists and notified again'];
      }
        $time = intval(microtime(true) * 1000);
        $orderText = $request->input('order');
        $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'RoomService','time'=>$time,'orderText'=>$orderText];
        $addRes = $this->addServiceOrder($orderPars);
        if ($addRes['result'] == 'failed') {
          return ['result'=>'failed','order'=>null,'error'=>'unable to insert order to db '];
        }
        $order = $addRes['order'];
        $oldDep = $room->dep;
        $room->dep = 'RoomService';
        $room->RoomService = $time;
        $room->RoomServiceText = $orderText;
        if($room->save()) {
        //   $arrRoom = [
        //     'dep'=> 'RoomService',
        //     'RoomService'=> $time,
        //     'RoomServiceText'=> $orderText
        //   ];
        //   $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
            $this->sendNotificationToServiceUsers('RoomService',$room);
            return ['result'=>'success','room service order'=>$order,'error'=>null];
        }
        else {
          $order->delete();
          return ['result'=>'failed','order'=>null,'error'=>'error saving updates to room in db'];
        }
    }

    public function addCheckoutOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved'];
      }
      if ($room->ReservationNumber == 0) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Checkout')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->Checkout = $oldOrder->dateTime;
        $room->save();
        $arrRoom = [
          'dep'=> 'Checkout',
          'Checkout'=> $oldOrder->dateTime
        ];
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        return ['result'=>'success','order'=>$oldOrder,'error'=>'room service order already exists and notified again'];
      }
      $time = intval(microtime(true) * 1000);
      $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Checkout','time'=>$time,'orderText'=>''];
      $addRes = $this->addServiceOrder($orderPars);
      if ($addRes['result'] == 'failed') {
        return ['result'=>'failed','order'=>'','error'=>'unable to insert order to db '];
      }
      $order = $addRes['order'];
      $oldDep = $room->dep;
      $room->dep = 'Checkout';
      $room->Checkout = $time;
      if($room->save()) {
        $arrRoom = [
          'dep'=> 'Checkout',
          'Checkout'=> $time,
        ];
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        if ($response->successful()) {
          return ['result'=>'success','room service order'=>$order,'error'=>''];
        }
        else {
          $room->dep = $oldDep;
          $room->RoomService = 0;
          $room->save();
          $order->delete();
          return ['result'=>'failed','order'=>'','error'=>'error saving updates to room in db'];
        }
      }
      else {
        $order->delete();
        return ['result'=>'failed','order'=>'','error'=>'error saving updates to room in db'];
      }
    }

    public function addCheckoutOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      return DB::transaction(function () use ($request) {
      $room = Room::lockForUpdate()->find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved'];
      }
      if ($room->ReservationNumber == 0) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','Checkout')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->Checkout = $oldOrder->dateTime;
        $room->save();
        return ['result'=>'success','order'=>$oldOrder,'error'=>'room service order already exists and notified again'];
      }
      $time = intval(microtime(true) * 1000);
      $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'Checkout','time'=>$time,'orderText'=>''];
      $addRes = $this->addServiceOrder($orderPars);
      if ($addRes['result'] == 'failed') {
        return ['result'=>'failed','order'=>'','error'=>'unable to insert order to db '];
      }
      $order = $addRes['order'];
      $oldDep = $room->dep;
      $room->dep = 'Checkout';
      $room->Checkout = $time;
      if($room->save()) {
        return ['result'=>'success','room service order'=>$order,'error'=>''];
      }
      else {
        $order->delete();
        return ['result'=>'failed','order'=>'','error'=>'error saving updates to room in db'];
      }
      });
    }

    public function addSOSOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      date_default_timezone_set('Asia/Riyadh');
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved'];
      }
      if ($room->ReservationNumber == 0) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is unreserved or reservation number is unavailable'];
      }
      $b = Booking::find($room->ReservationNumber);
      if ($b == null) {
        return ['result'=>'failed','order'=>'','error'=>'room '.$room->RoomNumber.' is un reserved or reservation number is unavailable'];
      }
      $oldOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep','SOS')->where('status',0)->first();
      if ($oldOrder != null ) {
        $room->SOS = $oldOrder->dateTime;
        $room->save();
        return ['result'=>'success','order'=>$oldOrder,'error'=>'room service order already exists and notified again'];
      }
      $time = intval(microtime(true) * 1000);
      $orderPars = ['RoomNumber'=>$room->RoomNumber,'reservationId'=>$b->id,'RorS'=>$b->RoomOrSuite,'dep'=>'SOS','time'=>$time,'orderText'=>''];
      $addRes = $this->addServiceOrder($orderPars);
      if ($addRes['result'] == 'failed') {
        return ['result'=>'failed','order'=>'','error'=>'unable to insert order to db '];
      }
      $order = $addRes['order'];
      $oldDep = $room->dep;
      $room->dep = 'SOS';
      $room->SOS = $time;
      if($room->save()) {
        return ['result'=>'success','room service order'=>$order,'error'=>''];
      }
      else {
        $order->delete();
        return ['result'=>'failed','order'=>'','error'=>'error saving updates to room in db'];
      }
    }

    public function getOpenCleanupOrders(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Cleanup')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','orders'=>$serviceorders,'error'=>''];
    }

    public function getOpenCleanupOrdersCount(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Cleanup')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','count'=>count($serviceorders),'error'=>''];
    }

    public function getOpenLaundryOrders(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Laundry')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','orders'=>$serviceorders,'error'=>''];
    }

    public function getOpenLaundryOrdersCount(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Laundry')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','count'=>count($serviceorders),'error'=>''];
    }

    public function getOpenRoomServiceOrders(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','RoomService')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','orders'=>$serviceorders,'error'=>''];
    }

    public function getOpenRoomServiceOrdersCount(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','RoomService')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','count'=>count($serviceorders),'error'=>''];
    }

    public function getOpenCheckoutOrders(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Checkout')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','orders'=>$serviceorders,'error'=>''];
    }

    public function getOpenCheckoutOrdersCount(Request $request) {
      $validator = Validator::make($request->all(),[
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','orders'=>'','error'=>$validator->errors()];
      }
      $serviceorders = Serviceorder::where('dep','Checkout')->where('status',0)->get();
      if ($serviceorders == null) {
        return ['result'=>'failed','orders'=>'','error'=>'unable to get orders from DB'];
      }
      return ['result'=>'success','count'=>count($serviceorders),'error'=>''];
    }

    public function putRoomOnDNDMode(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>'','error'=>$validator->errors()];
      }
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is un exsists'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room is not reserved'];
      }
      if ($room->DND > 0) {
        return ['result'=>'failed','order'=>'','error'=>'room already on DND mode'];
      }
      $time = intval(microtime(true) * 1000);
      $room->DND = $time;
      $room->dep = 'DND';
      if ($room->save()) {
        $this->copyRoomFromDBToFirebase($room);
        return ['result'=>'success','order'=>'DND','error'=>''];
      }
      else {
        return ['result'=>'failed','order'=>'','error'=>'could not put room on dnd in DB'];
      }
    }

    public function putRoomOnDNDModeControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','room'=>'','error'=>$validator->errors()];
      }
      $room = Room::find( $request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id is unavailable'];
      }
      if ($room->roomStatus != 2) {
        return ['result'=>'failed','order'=>'','error'=>'room is not reserved'];
      }
      if ($room->DND > 0) {
        return ['result'=>'failed','order'=>'','error'=>'room already on DND mode'];
      }
      $time = intval(microtime(true) * 1000);
      $room->DND = $time;
      $room->dep = 'DND';
      if ($room->save()) {
        return ['result'=>'success','order'=>'DND','error'=>''];
      }
      else {
        return ['result'=>'failed','order'=>'','error'=>'could not put room on dnd in DB'];
      }
    }

    public function finishServiceOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required',
        'jobnumber' => 'required',
        'order_type' => 'required|in:Cleanup,Laundry,RoomService,Checkout,Restaurant,SOS',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','order'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        $result = ['result'=>'failed','order'=>null,'error'=>'room id is unexsists'];
        return $result ;
      }
      $orderType = $request->input('order_type');
      $user = Serviceemployee::where('jobNumber',$request->input('jobnumber'))->first();
      if ($user == null ) {
        return ['result'=>'failed','order'=>$orderType,'error'=>'jobnumber '.$request->input('jobnumber').' is unavailable'];
      }
      $serviceOrder = Serviceorder::where('roomNumber',$room->RoomNumber)->where('dep',$orderType)->where('status',0)->first();
      if ($serviceOrder == null) {
       // return ['result'=>'failed','order'=>$orderType,'error'=>'no '.$orderType.' orders on room number '.$room->RoomNumber];
       $arrRoom = [
              'dep'=> $this->setDepRoom($room),
              $orderType=> '0'
            ];
            $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
        return ['result'=>'success',$orderType=>'finished','error'=>''];
      }
      $time = intval(microtime(true) * 1000);
      $serviceOrder->status = 1 ;
      $serviceOrder->responseDateTime = $time ;
      $serviceOrder->responseEmployee = $user->jobNumber;
      if ($serviceOrder->save()) {
        $oldOrderV = $room->$orderType;
        $room->$orderType = 0;
        $room->dep = $this->setDepRoom($room);
        if ($room->save()) {
            $arrRoom = [
              'dep'=> $this->setDepRoom($room),
              $orderType=> '0'
            ];
            if ($orderType == "RoomService") {
                $arrRoom = [
                    'dep'=> $this->setDepRoom($room),
                    $orderType=> '0',
                    'RoomServiceText'=> ''
                ];
            }
            $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
            return ['result'=>'success',$orderType=>'finished','error'=>''];
        }
        else {
          $serviceOrder->status = 0 ;
          $serviceOrder->responseDateTime = 0 ;
          $serviceOrder->responseEmployee = 0;
          $serviceOrder->save();
          return ['result'=>'failed','order'=>$orderType,'error'=>'unable to finish order in DB'];
        }
      }
      else {
        return ['result'=>'failed','order'=>$orderType,'error'=>'unable to finish order in DB'];
      }

    }

    public function cancelServiceOrder(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'order_type' => 'required|in:Cleanup,Laundry,RoomService,Checkout,Restaurant',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id '.$request->input('room_id').' is invailed'];
      }
      $orderType = $request->input('order_type');
      $orders = Serviceorder::where('dep',$orderType)->where('roomNumber',$room->RoomNumber)->where('status',0)->get();
      if ($orders == null || count($orders) == 0) {
        return ['result'=>'failed','order'=>'','error'=>'no '.$orderType.' orders for '.$room->RoomNumber];
      }
      $oldvalue = $room->$orderType;
      $room->$orderType = 0 ;
      $room->dep = $this->setDepRoom($room);
      if ($room->save()) {
        foreach($orders as $order) {
          $order->delete();
        }
        $this->copyRoomFromDBToFirebase($room);
        if ($orderType != 'Checkout') {
          $this->sendCancelNotificationToServiceUsers($orderType,$room);
        }
        return ['result'=>'success','order'.$orderType=>'canceled','error'=>''];
      }
      else {
        return ['result'=>'failed','order'=>'','error'=>'unable to finish order in DB'];
      }
    }

    public function cancelServiceOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'order_type' => 'required|in:Cleanup,Laundry,RoomService,Checkout,Restaurant,SOS',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id '.$request->input('room_id').' is invailed'];
      }
      $orderType = $request->input('order_type');
      $orders = Serviceorder::where('dep',$orderType)->where('roomNumber',$room->RoomNumber)->where('status',0)->get();
      if ($orders == null || count($orders) == 0) {
        //return ['result'=>'failed','order'=>'','error'=>'no '.$orderType.' orders for '.$room->RoomNumber];
        return ['result'=>'success','order'.$orderType=>'canceled','error'=>''];
      }
      $oldvalue = $room->$orderType;
      $room->$orderType = 0 ;
      $room->dep = $this->setDepRoom($room);
      if ($room->save()) {
        foreach($orders as $order) {
          $order->delete();
        }
        if ($orderType != 'Checkout') {
          $this->sendCancelNotificationToServiceUsers($orderType,$room);
        }
        return ['result'=>'success','order'.$orderType=>'canceled','error'=>''];
      }
      else {
        return ['result'=>'failed','order'=>'','error'=>'unable to finish order in DB'];
      }
    }

    public function cancelDNDOrderControlDevice(Request $request) {
      $validator = Validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','order'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','order'=>'','error'=>'room id '.$request->input('room_id').' is invailed'];
      }
      $rrr = $this->cancelDNDMode($room);
      if ($rrr){
          return ['result'=>'success','order'=>'','error'=>''];
      }
      else {
          return ['result'=>'failed','order'=>'','error'=>'dnd cancel failed'];
      }
    }

}
