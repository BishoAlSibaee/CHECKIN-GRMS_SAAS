<?php

namespace App\Http\Controllers\Concerns;

use App\Facades\Firebase;
use App\Models\Serverdevice;

trait ControlDeviceFirebase
{
    public function addControlDeviceToFirebase(Serverdevice $d) {
      $arrRoom = [
        'id' => $d->id,
        'name' => $d->name,
        'roomsIds'=> $d->roomsIds,
        'status'=> $d->status,
        'token'=> $d->token
      ];
      $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/ServerDevices/'.$d->name.'/'.'.json',$arrRoom);
      return $response->successful();
    }

    //________________________
    
    public function modifyControlDeviceFirebaseToken(Serverdevice $d,$token) {
      $arrRoom = [
        'token'=> $token
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServerDevices/'.$d->name.'/'.'.json',$arrRoom);
      return $response->successful();
    }

    public function modifyControlDeviceFirebaseStatus(Serverdevice $d,$status) {
      $arrRoom = [
        'status'=> $status
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServerDevices/'.$d->name.'/'.'.json',$arrRoom);
      return $response->successful();
    }

    public function modifyControlDeviceRoomsFirebase(Serverdevice $d,$ids) {
      $arrRoom = [
        'roomsIds'=> $ids
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServerDevices/'.$d->name.'/'.'.json',$arrRoom);
      return $response->successful();
    }
}
