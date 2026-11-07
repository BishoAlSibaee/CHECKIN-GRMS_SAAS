<?php

namespace App\Http\Controllers\Concerns;

use App\Facades\Firebase;
use App\Support\Tenant;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Roomtype;
use App\Models\Suite;

trait BuildingStructure
{
    // ___________________________________________________________________
    
    static function addFloor ($building_id,$floor_number) {
      $floor = new Floor();
      $floor->building_id = $building_id;
      $floor->floorNumber = $floor_number;
      $res = $floor->save();
      return $floor ;
    }

    static function addRoom($RoomNumber,$building,$building_id,$floor,$floorId) {
      $room = new Room();
      $room->RoomNumber = $RoomNumber;
      $room->hotel = Tenant::id();
      $room->Building = $building;
      $room->building_id = $building_id;
      $room->Floor = $floor;
      $room->floor_id = $floorId;
      if ($room->save()) {
        return $room;
      }
      return null ;
    }

    static function deleteFloor($id) {
      $floor = Floor::find($id);
      $res = $floor->delete();
      return $res ;
    }

    // what a room looks like in Firebase when it is new
    public function roomForFirebase(Room $room) {
      return [
        'id' => $room->id,
        'RoomNumber' => $room->RoomNumber,
        'Status'=> 0,
        'hotel'=> $room->hotel,
        'Building'=> $room->Building,
        'building_id'=> $room->building_id,
        'Floor'=> $room->Floor,
        'floor_id'=> $room->floor_id,
        'RoomType'=> '',
        'SuiteStatus'=> 0,
        'SuiteNumber'=> 0,
        'SuiteId'=> 0,
        'ReservationNumber'=> 0,
        'roomStatus'=> 1,
        'Tablet'=> 0,
        'dep'=> '',
        'Cleanup'=> 0,
        'Laundry'=> 0,
        'RoomService'=> 0,
        'RoomServiceText'=> '',
        'Checkout'=> 0,
        'Restaurant'=> 0,
        'Facility'=> '',
        'SOS'=> 0,
        'DND'=>0,
        'PowerSwitch'=> 0,
        'DoorSensor'=> 0,
        'MotionSensor'=> 0,
        'Thermostat'=> 0,
        'ZBGateway'=> 0,
        'online' =>0,
        'CurtainSwitch'=> 0,
        'ServiceSwitch'=> 0,
        'lock'=> 0,
        'Switch1'=> 0,
        'Switch2'=> 0,
        'Switch3'=> 0,
        'Switch4'=> 0,
        'LockGateway'=> '',
        'LockName'=> '',
        'powerStatus'=> 0,
        'curtainStatus'=> 0,
        'doorStatus'=> 0,
        'DoorWarning'=> 0,
        'temp'=> 0,
        'TempSetPoint'=> 25,
        'SetPointInterval'=> 1,
        'CheckInModeTime'=> 1,
        'CheckOutModeTime'=> 1,
        'WelcomeMessage'=> 'welcome G* ',
        'Logo'=> '',
        'token'=> ''
      ];
    }

    // the path of the room from the root of the database
    public function roomPathInFirebase(Room $room) {
      return $this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber;
    }

    public function addRoomToFirebase(Room $room) {
      $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->roomPathInFirebase($room).'.json',$this->roomForFirebase($room));
      return $response->successful();
    }

    // many new rooms in one call
    public function addRoomsToFirebase(array $rooms) {
      $values = [];
      foreach ($rooms as $room) {
        if ($room != null) {
          $values[$this->roomPathInFirebase($room)] = $this->roomForFirebase($room);
        }
      }
      return Firebase::updateMany($values);
    }

    function addBuildingToFirebase(Building $b ,array $floors) {
        $bArr = $this->putFloorsOfBuilding($floors);
        $resp = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$b->buildingNo.'.json',$bArr);
        return $resp->successful();
    }

    function addFloorToFirebase(Floor $f) {
        $building = Building::find($f->building_id);
        if ($building != null) {
          $fArr = $this->copyFloorToArray($f);
          $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$building->buildingNo.'/F'.$f->floorNumber.'.json',$fArr);
          return $response->successful();
        }
        return null;
    }

    function addSuiteToDBs(Building $b,Floor $f,String $rooms,String $roomsIds,int $suiteNumber) {
      $suite = new Suite();
      $suite->SuiteNumber = $suiteNumber;
      $suite->BuildingId = $b->id;
      $suite->FloorId = $f->id;
      $suite->Rooms = $rooms;
      $suite->RoomsId = $roomsIds;
      $suite->Building = $b->buildingNo;
      $suite->Floor = $f->floorNumber;
      $suite->Status = 0;
      $suite->Hotel = Tenant::id();
      if ($suite->save()) {
        $arrRoom = [
          'id' => $suite->id,
          'SuiteNumber' => $suite->SuiteNumber,
          'Rooms'=> $suite->Rooms,
          'RoomsId'=> $suite->RoomsId,
          'Hotel'=> Tenant::id(),
          'Building'=> $suite->Building,
          'BuildingId'=> $suite->BuildingId,
          'FloorId'=> $suite->FloorId,
          'Floor'=> $suite->Floor,
          'Status'=> $suite->Status
        ];
        $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$suite->Building.'/F'.$suite->Floor.'/S'.$suite->SuiteNumber.'.json',$arrRoom);
        return $suite;
      }
      return false ;
    }

    function copyBuildingToArray(Building $b) {
      return $bArr = [
        'id' => $b->id,
        'projectId' => $b->projectId,
        'buildingNo' => $b->buildingNo,
        'buildingName' => $b->buildingName,
        'floorsNumber' => $b->floorsNumber
      ];
    }

    function copyFloorToArray(Floor $f) {
      return $fArr = [
        'id' => $f->id ,
        'building_id' => $f->building_id,
        'floorNumber' => $f->floorNumber,
        'rooms' => $f->rooms
      ];
    }

    function putFloorsOfBuilding(array $floors) {
      $arr = array();
      $i=0;
      foreach($floors as $fl) {
        $i++;
        $arr['F'.($i)] = '';
      }
      return $arr;
    }

    function convertRoomToSuiteRoom(Suite $suite,Room $room) {
        $room->SuiteStatus = 1;
        $room->SuiteNumber = $suite->SuiteNumber;
        $room->SuiteId = $suite->id;
        if ($room->save()) {
          $arrRoom = [
            'SuiteStatus'=> 1,
            'SuiteNumber'=> $suite->SuiteNumber,
            'SuiteId'=> $suite->id
          ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
          return $response->successful();
        }
        else {
          return false;
        }
    }
}
