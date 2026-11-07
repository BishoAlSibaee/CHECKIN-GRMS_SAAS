<?php

namespace App\Http\Controllers\Concerns;

use App\Jobs\NotifyServiceUsers;
use App\Facades\Firebase;
use App\Support\Tenant;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Serviceorder;

trait ServiceOrderSupport
{
    public function addCleanupOrderToRoom(Room $room,String $reservationId,int $RorS) {
      $time = intval(microtime(true) * 1000);
      $room->Cleanup = $time ;
      $room->dep = 'Cleanup';
      $order = new Serviceorder();
      $order->roomNumber = $room->RoomNumber ;
      $order->Reservation = $room->ReservationNumber;
      $order->RorS = $RorS;
      $order->Hotel = Tenant::id();
      $order->dep = 'Cleanup';
      $order->dateTime = $time ;
      $order->orderText = '';
      $order->status = 0;
      $order->responseDateTime = 0;
      $order->responseEmployee = 0;
      if ($order->save()) {
        if($room->save()) {
          $arrRoom = [
            'dep'=> 'Cleanup',
            'Cleanup'=> $time,
          ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          if ($response->successful()) {
            $this->sendNotificationToServiceUsers('Cleanup',$room);
            $result = ['result'=>'success','cleanup order'=>$order,'error'=>null];
            return $result ;
          }
          else {
            $room->Cleanup = 0 ;
            $room->dep = '0';
            $room->save();
            $order->delete();
            $result = ['result'=>'failed','cleanup order'=>null,'error'=>'error saving room changes in firebase'];
            return $result ;
          }
        }
        else {
          $order->delete();
          $result = ['result'=>'failed','cleanup order'=>null,'error'=>'error saving room changes'];
          return $result ;
        }
      }
      else {
        $result = ['result'=>'failed','cleanup order'=>null,'error'=>'error saving order'];
        return $result ;
      }
    }

    public function addServiceOrder(array $params) {
      $order = new Serviceorder();
      $order->roomNumber = $params['RoomNumber'] ;
      $order->Reservation = $params['reservationId'] ;
      $order->RorS = $params['RorS'] ;
      $order->Hotel = Tenant::id();
      $order->dep = $params['dep'] ;
      $order->dateTime = $params['time'] ;
      $order->orderText = $params['orderText'] ;;
      $order->status = 0;
      $order->responseDateTime = 0;
      $order->responseEmployee = 0;
      if ($order->save()) {
        $res = ['result'=>'success','order'=>$order];
        return $res;
      }
      else {
        $res = ['result'=>'failed'];
        return $res;
      }
    }

    public function sendNotificationToServiceUsers(String $order , Room $room) {
        NotifyServiceUsers::dispatch($order, $room->id)->afterCommit();
        return ['queued' => true];
    }

    public function sendCancelNotificationToServiceUsers(String $order , Room $room) {
      NotifyServiceUsers::dispatch($order, $room->id, true)->afterCommit();
      return ['queued' => true];
    }

    public function setDepRoom(Room $room) {
        $orders = array();
        array_push($orders,$room->Cleanup);
        array_push($orders,$room->Laundry);
        array_push($orders,$room->RoomService);
        array_push($orders,$room->DND);
        array_push($orders,$room->SOS);
        array_push($orders,$room->Restaurant);
        array_push($orders,$room->Checkout);
        sort($orders);
        $biggest = $orders[(count($orders)-1)];
        $result = '';
        switch ($biggest) {
            case 0 :
            $result = '0';
            break;
          case $room->Cleanup :
            $result = 'Cleanup';
            break;
          case $room->Laundry :
            $result = 'Laundry';
            break;
          case $room->RoomService :
            $result = 'RoomService';
            break;
          case $room->DND :
            $result = 'DND';
            break;
          case $room->SOS :
            $result = 'SOS';
            break;
          case $room->Restaurant :
            $result = 'Restaurant';
            break;
          case $room->Checkout :
            $result = 'Checkout';
            break;
          
          default:
            $result = '0';
            break;
        }
        return $result;
    }

    function cancelAllServiceOrdersOnRoom(Room $room) {
      $orders = Serviceorder::where('status',0)->where(function($q) {
        $q->where('dep','Cleanup')
        ->orWhere('dep','Laundry')
        ->orWhere('dep','RoomService')
        ->orWhere('dep','Checkout');
      })->get();  
      if ($orders == null) {
        return true;
        if (count($orders) == 0) {
          return true;
        }
      }
      $room->Cleanup = 0;
      $room->Laundry = 0;
      $room->Checkout = 0;
      $room->RoomService = 0;
      if ($room->save()) {
        foreach($orders as $order) {
          $order->delete();
        }
        $this->copyRoomFromDBToFirebase($room);
      }
      else {
        return false;
      }
    }

    function cancelDNDMode(Room $room){
      if ($room->roomStatus != 2) {
        return false;
      }
      if ($room->DND == 0) {
        return true ;
      }
      $old = $room->DND;
      $room->DND = 0;
      $room->dep = $this->setDepRoom($room);
      if ($room->save()) {
          return true;
      }
      else {
         $room->DND = $old;
         $room->dep = 'DND';
        return false;
      }
    }
}
