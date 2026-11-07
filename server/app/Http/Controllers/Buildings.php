<?php

namespace App\Http\Controllers;

use Exception;
use App\Facades\Firebase;
use App\Support\Tenant;
use Validator;
use Illuminate\Http\Request;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Roomtype;
use App\Models\Suite;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

use App\Http\Controllers\Concerns\BuildingStructure;

class Buildings extends Controller
{
  use BuildingStructure;

//___________________________________________________________________
    // add functions

    public function addBuilding(Request $request) {

      $validator = validator::make($request->all(),[
        'building_number' => 'required|tenant_unique:buildings,buildingNo|numeric',
        'building_name' => 'required|tenant_unique:buildings,buildingName|max:40',
        'floors_number' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      $bid = $request->input('building_number');
      $bname = $request->input('building_name');
      $fnum = $request->input('floors_number');
      $pars = [$bid,$bname,$fnum];
      DB::beginTransaction();
      try{
            $building = new Building();
            $building->projectId = Tenant::id();
            $building->buildingNo = $bid;
            $building->buildingName = $bname;
            $building->floorsNumber = $fnum;
            $floors = array();
            if ($building->save()) {
              for ($i=0;$i<$fnum;$i++) {
                $fl = new Floor();
                $fl->building_id = $building->id;
                $fl->floorNumber = $i+1;
                $fl->rooms = 0;
                $fl->save();
                array_push($floors,$fl);
              }
              $this->addBuildingToFirebase($building,$floors);
              DB::commit();
              return ['result'=>'success','insertedRow'=>$building,'error'=>null];
            }
      }
      catch(Exception $e) {
        DB::rollback();
        return ['result'=>'failed','insertedRow'=>null,'error'=>'error '.$e->getMessage()];
      }
      
    }

    public function addFloorRooms(Request $request) {
      $validator = validator::make($request->all(),[
        'BuildingId' => 'required|numeric',
        'FloorId'=> 'required|numeric',
        'Rooms'=> 'required|numeric',
        'start'=> 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','insertedRow'=>'','error'=>$validator->errors()];
      }
        $building_id = $request->input('BuildingId');
        $startRoom = $request->input('start');
        $roomsNum = $request->input('Rooms');
        $floorId = $request->input('FloorId');
        $insertedRooms = array();
        $F = Floor::find($floorId);
        if ($F == null ) {
          return ['result'=>'failed','insertedRow'=>'','error'=>'this floor id '.$floorId.' is unavailable'];
        }
        $B = Building::find($building_id);
        if ($B == null) {
          return ['result'=>'failed','insertedRow'=>'','error'=>'this building id '.$building_id.' is unavailable'];
        }
        if ($F->building_id != $building_id) {
          return ['result'=>'failed','insertedRow'=>'','error'=>'building id '.$building_id.' does not match floor '.$floor.' !.. floor '.$floor.' building id is '.$F->building_id];
        }
        $rrr = Room::where('building_id',$B->id)->where('RoomNumber','=',$startRoom)->first();
        if ($rrr != null) { 
          return ['result'=>'failed','insertedRow'=>'','error'=>'room number '.$startRoom.' already taken '];
        }
        DB::beginTransaction();
        try{
              for ($i=0 ; $i < $roomsNum ; $i++) {
                $RoomNumber = $startRoom + $i ;
                $insertedRooms[$i] = self::addRoom($RoomNumber,$B->buildingNo,$B->id,$F->floorNumber,$F->id);
              }
              $this->addRoomsToFirebase($insertedRooms);
              $floor = Floor::find($floorId);
              $floor->rooms = $floor->rooms + $roomsNum ;
              $floor->save();
              DB::commit();
              return ['result'=>'success','insertedRow'=>$insertedRooms,'error'=>''];
          }
          catch(Exception $e) {
            DB::rollback();
            return ['result'=>'failed','insertedRow'=>'','error'=>'error '.$e->getMessage()];
          }
    }

    public function addOneRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_number' => 'required|numeric',
        'building_id' => 'required|numeric',
        'floor_id'=> 'required|numeric'
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','insertedRow'=>'','error'=>$validator->errors()];
      }
      $b = Building::find($request->input('building_id'));
      if ($b == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'buiiding id '.$request->input('building_id').' is unavalable'];
      }
      $f = Floor::find($request->input('floor_id'));
      if ($f == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'floor id '.$request->input('floor_id').' is unavalable'];
      }
      if ($f->building_id != $b->id) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'floor id '.$f->id.' is not related to building id '.$b->id];
      }
      $room = Room::where('RoomNumber',$request->input('room_number'))->first();
      if ($room != null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'room number '.$request->input('room_number').' is already exists in building number '.$room->Building];
      }
      DB::beginTransaction();
      try {
          $room = new Room();
          $room->RoomNumber = $request->input('room_number');
          $room->hotel = Tenant::id();
          $room->Building = $b->buildingNo;
          $room->building_id = $b->id;
          $room->Floor = $f->floorNumber;
          $room->floor_id = $f->id;
          $room->save();
          $f->rooms = $f->rooms +1;
          $f->save();
          DB::commit();
          $this->addRoomToFirebase($room);
          return ['result'=>'success','insertedRow'=>$room,'error'=>''];
        }
        catch(\Exception $e){
          DB::rollBack();
          return ['result'=>'failed','insertedRow'=>'','error'=>'error '.$e->getMessage()];
        }
    }

    public function addOneFloor(Request $request) {
      $validator = validator::make($request->all(),[
        'start' => 'required|numeric',
        'building_id' => 'required|numeric',
        'floor_number' => 'required|numeric',
        'rooms' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
      }
      $b = Building::find($request->input('building_id'));
      if ($b == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'building id '.$request->input('building_id').' is unavailable'];
      }
      $f = Floor::where('floorNumber',$request->input('floor_number'))->where('building_id',$b->id)->first();
      if ($f != null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'floor number '.$f->floorNumber.' is already exists in building '.$b->buildingNo];
      }
      $startRoom = Room::where('building_id',$b->id)->where('RoomNumber',$request->input('start'))->first();
      if ($startRoom != null ) { 
        return ['result'=>'failed','insertedRow'=>'','error'=>'room number '.$request->input('start').' already taken '];
      }
      if ($request->input('rooms') > 99) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'rooms must be less than 100'];
      }
      DB::beginTransaction();
        try{
          $floor = new Floor() ;
          $floor->building_id = $request->input('building_id');
          $floor->floorNumber = $request->input('floor_number');
          $floor->rooms = $request->input('rooms');
          $floor->save();
          $building = Building::find($floor->building_id);
          $building->floorsNumber = $building->floorsNumber + 1 ;
          $building->save();
          $newRooms = [];
          for ($i=0;$i < $floor->rooms;$i++) {
            $RoomNumber = $request->input('start') + $i ;
            $newRooms[] = self::addRoom($RoomNumber,$building->buildingNo,$building->id,$floor->floorNumber,$floor->id);
          }
          $this->addRoomsToFirebase($newRooms);
          DB::commit();
          return ['result'=>'success','insertedRow'=>$floor,'error'=>null];
        }
        catch(\Exception $e){
          DB::rollback();
          return ['result'=>'failed','insertedRow'=>'','error'=>'error '.$e->getMessage()];
        }
    }

    public function addSuite(Request $request) {
      $validator = validator::make($request->all(),[
        'suite_number' => 'required|numeric|tenant_unique:suites,SuiteNumber',
        'building_id' => 'required|numeric',
        'floor_id' => 'required|numeric',
        'room_ids' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
      }
      $b = Building::find($request->input('building_id'));
      if($b == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'building id '.$request->input('building_id').'is unavailable'];
      }
      $f = Floor::find($request->input('floor_id'));
      if($f == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'floor id '.$request->input('floor_id').'is unavailable'];
      }
      if($f->building_id != $b->id) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'floor id '.$f->id.' does not exists in building id '.$b->id];
      }
      $Ids = explode( "-", $request->input('room_ids'));
      if ($Ids == null || count($Ids) == 0) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'rooms ids is unavailable'];
      }
      $roomsNum = '';
      for ($i=0;$i<count($Ids);$i++) {
          $r = Room::find($Ids[$i]);
          if ($i == 0) {
              $roomsNum = $r->RoomNumber;
          }
          else{
              $roomsNum = $roomsNum . '-' . $r->RoomNumber;
          }
      }
      $suite = $this->addSuiteToDBs($b,$f,$roomsNum,$request->input('room_ids'),$request->input('suite_number'));
      if ($suite != null) {
        for ($i=0;$i<count($Ids);$i++) {
          $room = Room::find($Ids[$i]);
          if ($room != null) {
            $this->convertRoomToSuiteRoom($suite,$room);
          }
        }
        return ['result'=>'success','insertedRow'=>$suite,'error'=>''];
      }
      return ['result'=>'failed','insertedRow'=>'','error'=>'unable to save suite in DB '];
      
    }

    public function deleteBuilding(Request $request) {
      $validator = validator::make($request->all(),[
        'building_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','delete'=>null,'error'=>$validator->errors()];
        return $result ;
      }
       $building = Building::find($request->input('building_id'));
       if ($building == null) {
        return ['result'=>'failed','delete'=>null,'error'=>'building id '.$request->input('building_id').' is unavailable'];
       }
       DB::beginTransaction();
       try {
        $rooms = Room::where('building_id','=',$building->id)->get();
        if ($rooms != null && count($rooms) >0) {
          for ($i=0;$i<count($rooms);$i++) {
            $rooms[$i]->delete();
          }
        }
        $suites = Suite::where('BuildingId',$building->id)->get();
        if ($suites != null && count($suites) > 0) {
          foreach($suites as $suite) {
            $suite->delete();
          }
        }
        $floors = Floor::where('building_id','=',$building->id)->get();
        for ($i=0;$i<count($floors);$i++) {
          $floors[$i]->delete();
        }
        $building->delete();
        DB::commit();
        $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$building->buildingNo.'.json');
        return ['result'=>'success','delete'=>'building deleted','error'=>''];
       }
       catch(Exception $e) {
        DB::rollBack();
         return ['result'=>'failed','delete'=>'','error'=>$e->getMessage()];
       }
      
    }

    public function deleteFloorAndRooms(Request $request) {
      $validator = validator::make($request->all(),[
        'floor_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      $floor = Floor::find($request->input('floor_id'));
      if ($floor == null) {
        return ['result'=>'failed','delete'=>'','error'=>'floor id '.$request->input('floor_id').' is unavailable'];
      }
      DB::beginTransaction();
      try {
        $rooms = Room::where('floor_id','=',$floor->id)->get();
        if ($rooms != null && count($rooms) >0) {
          foreach($rooms as $room) {
            $room->delete();
          }
        }
        $suites = Suite::where('FloorId',$floor->id)->get();
        if ($suites != null && count($suites) > 0) {
          foreach($suites as $suite) {
            $suite->delete();
          }
        }
        $building = Building::find($floor->building_id);
        $building->floorsNumber = $building->floorsNumber -1 ;
        $building->save();
        $floor->delete();
        DB::commit();
        $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$building->buildingNo.'/F'.$floor->floorNumber.'.json');
        return ['result'=>'success','delete'=>'floor deleted','error'=>''];
      }
      catch(Exception $e) {
        DB::rollBack();
        return ['result'=>'failed','delete'=>'','error'=>$e->getMessage()];
      }
      
    }

    public function deleteRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->input('room_id'));
      if ($room == null) {
        return ['result'=>'failed','delete'=>'delete failed ','error'=>'room id is unavailable'];
      }
       DB::beginTransaction();
       try {
        $floor = Floor::find($room->floor_id);
        $floor->rooms = $floor->rooms -1;
        $floor->save();
        $room->delete();
        DB::commit();
        $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$floor->floorNumber.'/R'.$room->RoomNumber.'.json');
        return ['result'=>'success','delete'=>'room deleted','error'=>''];
       }
       catch(Exception $e) {
        DB::rollBack();
        return ['result'=>'failed','insertedRow'=>'','error'=>$e->getMessage()];
       }
    }

    public function deleteRoomType(Request $request) {
      $validator = validator::make($request->all(),[
        'room_type_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
        $room = Roomtype::find($request->input('room_type_id'));
        if ($room != null) {
          $room->delete();
          return ['result'=>'success','delete'=>'room type deleted','error'=>''];
        }
        else {
          return ['result'=>'failed','delete'=>'delete failed ','error'=>'room type id is unavailable'];
        }
    }

    public function deleteSuite(Request $request) {
      $validator = validator::make($request->all(),[
        'suite_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','delete'=>'','error'=>$validator->errors()];
      }
      $suite = Suite::find($request->input('suite_id'));
      if ($suite == null) {
        return ['result'=>'failed','insertedRow'=>'','error'=>'suite id '.$request->input('suite_id').' is unavailable'];
      }
      DB::beginTransaction();
       try {
        $rooms = Room::where('SuiteId',$suite->id)->get();
        if ($rooms != null && count($rooms) > 0) {
          foreach($rooms as $room) {
            $room->SuiteId = 0 ;
            $room->SuiteStatus = 0 ;
            $room->SuiteNumber = 0 ;
            $room->save();
            $roomArr = [
              'SuiteId' => 0,
              'SuiteStatus' => 0,
              'SuiteNumber' => 0
            ];
            $resp = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$roomArr);
          }
        }
        $suite->delete();
        DB::commit();
        $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$suite->Building.'/F'.$suite->Floor.'/S'.$suite->SuiteNumber.'.json');
        return ['result'=>'success','delete'=>'suite deleted','error'=>''];
       }
       catch(Exception $e) {
        DB::rollBack();
        return ['result'=>'failed','insertedRow'=>'','error'=>$e->getMessage()];
       }
    }

//___________________________________________________________________
    // get functions

    public function getBuildings() {
      return Building::all();
    }

    public function getFloors() {
      return Floor::all();
    }

    public function getRooms() {
      return Room::all();
    }

    public function getRoomByNumber(Request $request) {
        $validator = validator::make($request->all(),[
        'room_number' => 'required|numeric|tenant_exists:rooms,RoomNumber',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $room = Room::where('RoomNumber',$request->room_number)->first();
      return $room;
    }

    public function getSuites() {
        return Suite::all();
    }

    // The types of rooms of the hotel (Standard, Deluxe...). A name is used once in a hotel.
    public function addRoomType(Request $request) {
      $validator = validator::make($request->all(),[
        'room_type' => 'required|string|max:100',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','roomType'=>null,'error'=>$validator->errors()];
      }
      $name = trim($request->input('room_type'));
      if (Roomtype::where('type',$name)->exists()) {
        return ['result'=>'failed','roomType'=>null,'error'=>'this room type already exists'];
      }
      $type = new Roomtype();
      $type->hotel = Tenant::hotel()->name;
      $type->type = $name;
      $type->save();
      return ['result'=>'success','roomType'=>$type,'error'=>''];
    }

    public function modifyRoomType(Request $request) {
      $validator = validator::make($request->all(),[
        'room_type_id' => 'required|numeric|tenant_exists:roomtypes,id',
        'room_type' => 'required|string|max:100',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','roomType'=>null,'error'=>$validator->errors()];
      }
      $name = trim($request->input('room_type'));
      if (Roomtype::where('type',$name)->where('id','!=',$request->input('room_type_id'))->exists()) {
        return ['result'=>'failed','roomType'=>null,'error'=>'this room type already exists'];
      }
      $type = Roomtype::find($request->input('room_type_id'));
      $type->type = $name;
      $type->save();
      return ['result'=>'success','roomType'=>$type,'error'=>''];
    }

    public function getRoomTypes() {
        return Roomtype::all();
    }

    public function getFloorRooms(Request $request) {
      $validator = validator::make($request->all(),[
        'floor_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','rooms'=>'','error'=>$validator->errors()];
      }
      $floor = Floor::find($request->input('floor_id'));
      if ($floor == null) {
        return ['result'=>'failed','rooms'=>'','error'=>'floor id '.$request->input('floor_id').' is unavailable'];
      }
      $rooms = Room::where('floor_id',$request->input('floor_id'))->get();
      if ($rooms == null || count($rooms) == 0) {
        return ['result'=>'failed','rooms'=>'','error'=>'no rooms registered in floor number '.$floor->floorNumber];
      }
      return ['result' => 'success','rooms'=>$rooms,'error'=>''];
    }

    public function getFloorSuites(Request $request) {
      $validator = validator::make($request->all(),[
        'floor_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','suites'=>'','error'=>$validator->errors()];
      }
      $floor = Floor::find($request->input('floor_id'));
      if ($floor == null) {
        return ['result'=>'failed','suites'=>'','error'=>'floor id '.$request->input('floor_id').' is unavailable'];
      }
      $suites = Suite::where('FloorId',$request->input('floor_id'))->get();
      if ($suites == null || count($suites) == 0) {
        return ['result'=>'failed','suites'=>'','error'=>'no suites registered in floor number '.$floor->floorNumber];
      }
      return ['result' => 'success','suites'=>$suites,'error'=>''];
    }

    public function getBuildingFloors(Request $request) {
      $validator = validator::make($request->all(),[
        'building_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','floors'=>'','error'=>$validator->errors()];
      }
      $building = Building::find($request->input('building_id'));
      if ($building == null) {
        return ['result'=>'failed','floors'=>'','error'=>'building id '.$request->input('building_id').' is unavailable'];
      }
      $floors = Floor::where('building_id',$building->id)->get();
      if ($floors == null || count($floors) == 0) {
        return ['result'=>'failed','floors'=>'','error'=>'no floors registered in building number '.$building->buildingNo];
      }
      return ['result' => 'success','floors'=>$floors,'error'=>''];
    }

    public function getBuildingRooms(Request $request) {
      $validator = validator::make($request->all(),[
        'building_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','rooms'=>'','error'=>$validator->errors()];
      }
      $building = Building::find($request->input('building_id'));
      if ($building == null) {
        return ['result'=>'failed','rooms'=>'','error'=>'building id '.$request->input('building_id').' is unavailable'];
      }
      $rooms = Room::where('building_id',$building->id)->get();
      if ($rooms == null || count($rooms) == 0) {
        return ['result'=>'failed','rooms'=>'','error'=>'no floors registered in building number '.$building->buildingNo];
      }
      return ['result' => 'success','rooms'=>$rooms,'error'=>''];
    }

    public function getRoomByRoomNumber(Request $request) {
      $validator = validator::make($request->all(),[
        'room_number' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','rooms'=>'','error'=>$validator->errors()];
      }
      $room = Room::where('RoomNumber',$request->room_number)->get();
      if ($room = null) {
          return ['result'=>'failed','error'=>'room number is unavailable'];
      }
      return ['result'=>'success','error'=>'','room'=>$room];
    }

    public function getReservationRooms(Request $request) {
      $validator = validator::make($request->all(),[
        'reservation_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','rooms'=>'','error'=>$validator->errors()];
      }
      $booking = Booking::find($request->reservation_id);
      if ($booking == null) {
          return ['result'=>'failed','error'=>'reservation is unavailable'];
      }
      $rooms = array();
      if ($booking->RoomOrSuite == 1) {
          $r = Room::where('RoomNumber',$booking->RoomNumber)->first();
          if ($r == null) {
          return ['result'=>'failed','error'=>'reservation room is unavailable'];
        }
        array_push($rooms,$r);
      }
      else if($booking->RoomOrSuite == 2) {
          $s = Suite::where('SuiteNumber',$booking->RoomNumber)->first();
          if ($s == null) {
          return ['result'=>'failed','error'=>'reservation suite is unavailable'];
        }
          $RR = Room::where('SuiteId',$s->id)->get();
          for ($i=0;$i<count($RR);$i++) {
            array_push($rooms,$RR[$i]);
          }
      }
      if ($booking->MultiRooms == 1) {
          $addRooms = Room::whereHas('bookings',function($q) use ($booking) {
              $q->where('bookings.id',$booking->id);
          })->orderBy('id')->get();
          foreach ($addRooms as $R) {
              array_push($rooms,$R);
          }
      }

      return ['result'=>'success','error'=>'','rooms'=>$rooms];
    }

//___________________________________________________________________
    // modify functions
    
    public function setRoomLockId(Request $request) {
        $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'lock_id' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','error'=>'room id is unavailable'];
      }
      $room->LockName = $request->lock_id;
      try{
          $room->save();
          return ['result'=>'success','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','error'=>$e->getMessage()];
      }
    }

    public function modifyBuilding(Request $request) {
      $validator = validator::make($request->all(),[
        'building_id' => 'required|numeric',
        'building_number' => 'numeric|min:1|tenant_unique:buildings,buildingNo',
        'building_name' => 'tenant_unique:buildings,buildingName|max:40',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','update'=>'','error'=>$validator->errors()];
        return $result ;
      }
      $b = Building::find($request->building_id);
      if ($b == null) {
          return ['result'=>'failed','update'=>'','error'=>'building id invailed'];
      }
      $b->buildingNo = $request->building_number;
      $b->buildingName = $request->building_name;
      $b->save();
      return ['result'=>'success','update'=>$b,'error'=>''];
    }

    public function modifyRoom(Request $request) {
      $validator = validator::make($request->all(),[
        'room_id' => 'required|numeric',
        'room_number' => 'required|numeric|min:1|tenant_unique:rooms,RoomNumber',
        'room_type' => '',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','update'=>'','error'=>$validator->errors()];
      }
      $room = Room::find($request->room_id);
      if ($room == null) {
          return ['result'=>'failed','update'=>'','error'=>'room id invailed'];
      }
      $room->RoomNumber = $request->room_number;
      if ($request->room_type != null) {
          $room->RoomType = $request->room_type;
      }
      
      $room->save();
      return ['result'=>'success','update'=>$room,'error'=>''];
    }
}
