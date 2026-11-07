<?php

namespace App\Http\Controllers\Concerns;

use App\Facades\Firebase;
use App\Models\Suite;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;

trait RoomStateInFirebase
{
    // helpers functions
    
    public function setCheckinModeActiveInFirebase($status) {
        $arrStatus = [
        'CheckinModeActive'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setClientInPowerOffInFirebase($status) {
        $arrStatus = [
        'PoweroffClientIn'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setsetPoweroffAfterHKInFirebase($status) {
        $arrStatus = [
        'PoweroffAfterHK'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setClientBackActionsInFirebase($actions) {
        $arrStatus = [
        'OnClientBack'=> $actions,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setHKPrepareTimeInFirebase($time) {
        $arrStatus = [
        'HKCleanupTime'=> $time,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckinModeActionInFirebase($status) {
        $arrStatus = [
        'CheckinActions'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setACSenarioActiveInFirebase($status) {
        $arrStatus = [
        'ACSenarioActive'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    // the settings of the power scenario, for the control devices of the hotel
    public function setPowerScenarioInFirebase($column, $status) {
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json', [$column => $status]);
        return $response->successful();
    }

    public function setGuestAppActiveInFireBase($status) {
        $arrStatus = [
        'GuestApp'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckoutTimeInFireBase($status) {
        $arrStatus = [
        'CheckoutTime'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckoutModeActionInFirebase($status) {
        $arrStatus = [
        'CheckoutActions'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckoutModeActiveInFirebase($status) {
        $arrStatus = [
        'CheckoutModeActive'=> $status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setTemperatureSetPointInFirebase($temperature) {
        $arrStatus = [
        'Temp'=> $temperature,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setSetPointIntervalInFirebase($inter) {
        $arrStatus = [
        'Interval'=> $inter,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setDoorsWarningIntervalInFirebase($inter) {
        $arrStatus = [
        'DoorWarning'=> $inter,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckinModeDurationInFirebase($inter) {
        $arrStatus = [
        'CheckInModeTime'=> $inter,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setCheckoutModeDurationInFirebase($inter) {
        $arrStatus = [
        'CheckOutModeTime'=> $inter,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function setWelcomeMessageInFirebase($message) {
        $arrStatus = [
        'WelcomeMessage'=> $message,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ProjectVariables'.'.json',$arrStatus);
      return $response->successful();
    }

    public function reserveRoomInFirebase(Room $room , Booking $b) {

      if ($b->RoomOrSuite == 1) {
        $arrRoom = [
          'ReservationNumber'=> $b->id,
          'roomStatus'=> 2,
          'dep'=> '0',
          'Cleanup'=> 0,
          'Laundry'=> 0,
          'RoomService'=> 0,
          'RoomServiceText'=> '',
          'Checkout'=> 0,
          'Restaurant'=> 0,
          'SOS'=> 0,
          'DND'=> 0,
          'reservationType'=> $b->GuestControl
        ];
      }
      else {
        $arrRoom = [
          'SuiteStatus'=> 2,
          'ReservationNumber'=> $b->id,
          'roomStatus'=> 2,
          'dep'=> '0',
          'Cleanup'=> 0,
          'Laundry'=> 0,
          'RoomService'=> 0,
          'RoomServiceText'=> '',
          'Checkout'=> 0,
          'Restaurant'=> 0,
          'DND'=> 0,
          'SOS'=> 0,
        ];
      }
      $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function reserveSuiteInFirebase(Suite $suite) {
      $suites = [
        'Status' => 1,
      ];
      $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$suite->Building.'/F'.$suite->Floor.'/S'.$suite->SuiteNumber.'.json',$suites);
      return $response->successful();
    }

    public function checkoutRoomInFirebase(Room $room,Booking $b) {
      $time = intval(microtime(true) * 1000);
      if ($b->RoomOrSuite == 1) {
        $arrRoom = [
          'ReservationNumber'=> 0,
          'roomStatus'=> 3,
          'dep'=> 'Cleanup',
          'Cleanup'=> $time,
          'Laundry'=>0,
          'RoomService'=>0,
          'DND'=>0,
          'SOS'=>0,
          'Checkout'=>0,
          'Restaurant' =>0,
          'reservationType' => 0
        ];
      }
      else {
        $arrRoom = [
          'SuiteStatus'=> 1,
          'ReservationNumber'=> 0,
          'roomStatus'=> 3,
          'dep'=> 'Cleanup',
          'Cleanup'=> $time,
          'Laundry'=>0,
          'RoomService'=>0,
          'DND'=>0,
          'SOS'=>0,
          'Checkout'=>0,
          'Restaurant' =>0,
          'reservationType' => 0
        ];
      }
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function checkoutSuiteInFirebase(Suite $suite) {
      $suites = [
        'Status' => 0,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$suite->Building.'/F'.$suite->Floor.'/S'.$suite->SuiteNumber.'.json',$suites);
      return $response->successful();
    }

    public function prepareRoomInFirebase(Room $room) {
      $arrRoom = [
        'roomStatus'=> 1,
        'dep'=> '0',
        'Cleanup'=> 0,
        'Laundry'=>0,
        'DND'=>0,
        'RoomService'=>0,
        'SOS'=>0,
        'Checkout'=>0
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setRoomOutOfServiceInFirebase(Room $room) {
        $arrRoom = [
        'roomStatus'=> 4,
        'dep'=> '0',
        'DND'=> 0,
        'Cleanup'=> 0,
        'Laundry'=> 0,
        'RoomService'=> 0,
        'RoomServiceText'=> '',
        'Checkout'=> 0,
        'Restaurant'=> 0,
        'SOS'=> 0,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setDoorOpenOrClosedInFirebase(Room $room,$status) {
        $arrRoom = [
        'doorStatus'=>$status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setRoomOnlineOrOfflineInFirebase(Room $room,$status) {
        $arrRoom = [
        'online'=>$status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setPowerOnOrOffInFirebase(Room $room,$status) {
        $arrRoom = [
        'powerStatus'=>$status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setClientInOrOutInFirebase(Room $room,$status) {
        $arrRoom = [
        'ClientIn'=>$status,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function backRoomFromOutOfServiceInFirebase(Room $room) {
        $arrRoom = [
        'roomStatus'=> 1,
        'dep'=> '0',
        'DND'=> 0,
        'Cleanup'=> 0,
        'Laundry'=> 0,
        'RoomService'=> 0,
        'RoomServiceText'=> '',
        'Checkout'=> 0,
        'Restaurant'=> 0,
        'SOS'=> 0,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function finishDNDInFirebase(Room $room) {
      $arrRoom = [
        'dep'=> $this->setDepRoom($room),
        'DND'=> 0,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function putRoomOnDNDInFirebase(Room $room) {
        $time = intval(microtime(true) * 1000);
      $arrRoom = [
        'dep'=> 'DND',
        'DND'=> $time,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function copyRoomFromDBToFirebase(Room $room) {
      $arrRoom = [
        'id' => $room->id,
        'RoomNumber' => $room->RoomNumber,
        'Status'=> $room->Status,
        'hotel'=> $room->hotel,
        'Building'=> $room->Building,
        'building_id'=> $room->building_id,
        'Floor'=> $room->Floor,
        'floor_id'=> $room->floor_id,
        'RoomType'=> $room->RoomType,
        'SuiteStatus'=> $room->SuiteStatus,
        'SuiteNumber'=> $room->SuiteNumber,
        'SuiteId'=> $room->SuiteId,
        'ReservationNumber'=> $room->ReservationNumber,
        'roomStatus'=> $room->roomStatus,
        'Tablet'=> $room->Tablet,
        'dep'=> $room->dep,
        'DND'=> $room->DND,
        'Cleanup'=> $room->Cleanup,
        'Laundry'=> $room->Laundry,
        'RoomService'=> $room->RoomService,
        'RoomServiceText'=> $room->RoomServiceText,
        'Checkout'=> $room->Checkout,
        'Restaurant'=> $room->Restaurant,
        'Facility'=> $room->Facility,
        'SOS'=> $room->SOS,
        'PowerSwitch'=> $room->PowerSwitch,
        'DoorSensor'=> $room->DoorSensor,
        'MotionSensor'=> $room->MotionSensor,
        'Thermostat'=> $room->Thermostat,
        'ZBGateway'=> $room->ZBGateway,
        'online' => $room->online, 
        'CurtainSwitch'=> $room->CurtainSwitch,
        'ServiceSwitch'=> $room->ServiceSwitch,
        'lock'=> $room->lock,
        'Switch1'=> $room->Switch1,
        'Switch2'=> $room->Switch2,
        'Switch3'=> $room->Switch3,
        'Switch4'=> $room->Switch4,
        'LockGateway'=> $room->LockGateway,
        'LockName'=> $room->LockName,
        'powerStatus'=> $room->powerStatus,
        'curtainStatus'=> $room->curtainStatus,
        'doorStatus'=> $room->doorStatus,
        'DoorWarning'=> $room->DoorWarning,
        'temp'=> $room->temp,
        'TempSetPoint'=> $room->TempSetPoint,
        'SetPointInterval'=> $room->SetPointInterval,
        'CheckInModeTime'=> $room->CheckInModeTime,
        'CheckOutModeTime'=> $room->CheckOutModeTime,
        'WelcomeMessage'=> $room->WelcomeMessage,
        'Logo'=> $room->Logo,
        'token'=> $room->token
      ];
      $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    // one field of every room: a single update in the database and a single call to Firebase,
    // not one call for each room. Returns the new value once for each room (null when Firebase refused).
    private function setRoomsField(string $column, $value) {
      Room::query()->update([$column => $value]);
      $paths = [];
      foreach (Room::all() as $room) {
        $paths[$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'/'.$column] = $value;
      }
      $accepted = Firebase::updateMany($paths);
      return array_fill(0, count($paths), $accepted ? $value : null);
    }
}
