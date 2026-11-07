<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use Illuminate\Http\Request;
use App\Models\Facility;
use App\Models\Facilitytype;
use App\Models\Facilityuser;
use App\Models\Parking;
use Validator;

class Facilitys extends Controller
{
    //
    

    public function addFacility(Request $request) {
      $validator = Validator::make($request->all(),[
        'type_id' => 'required|numeric',
        'type_name' => 'required',
        'name' => 'required|max:100|min:2',
        'control' => 'numeric',
        'photo' => 'required',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
        return $result ;
      }
        try{
          $facility = new Facility();
          $facility->Hotel = Tenant::id();
          $facility->TypeId = $request->input('type_id');
          $facility->TypeName = $request->input('type_name');
          $facility->Name = $request->input('name');
          $facility->Control = $request->input('control');
          $image_path = $request->file('photo')->store('images','public');
          $facility->photo = $this->URL.$image_path;
          $facility->save();
          $fuser = new Facilityuser();
          $fuser->facility_id = $facility->id;
          $fuser->UserName = $facility->Name;
          $fuser->Password = $facility->Name;
          $fuser->Name = $facility->Name;
          $fuser->Mobile = 0;
          $fuser ->token = "0";
          $fuser->save();
          $result = ['result'=>'success','insertedRow'=>$facility,'error'=>null];
        }
        catch(\Exception $e){
          $result = ['result'=>'failed','insertedRow'=>null,'error'=>'error '.$e->getMessage()];
        }
      return $result ;
    }

    public function addFacilityType(Request $request) {
      $validator = Validator::make($request->all(),[
        'name' => 'required|max:50|unique:facilitytypes,Name',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
        return $result ;
      }
        try{
          $facilityType = new Facilitytype();
          $facilityType->Name = $request->input('name');
          $facilityType->save();
          $result = ['result'=>'success','insertedRow'=>$facilityType,'error'=>null];
        }
        catch(\Exception $e){
          $result = ['result'=>'failed','insertedRow'=>null,'error'=>'error '.$e->getMessage()];
        }
      return $result ;
    }

    public function addParking(Request $request) {
        $validator = Validator::make($request->all(),[
        'building_id' => 'required|numeric|tenant_exists:buildings,id',
        'number' => 'required|numeric',
        'capacity' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result' => 'failed', 'code' => -1, 'error' => $validator->errors()];
      }
      
      $p = Parking::where('building_id',$request->building_id)->where('number',$request->number)->first();
      if ($p != null) {
          return ['result' => 'failed','code' => -1, 'error' => 'parking number' . $request->number . 'already exists'];
      }
      
      $parking = new Parking();
      $parking->building_id = $request->building_id;
      $parking->number = $request->number;
      $parking->capacity = $request->capacity;
      $parking->save();
      return ['result' => 'success' , 'code' => 1, 'parking' => $parking];
    }

    // get functions

    public function getFacilityTypes () {
      return Facilitytype::all();
    }

    public function getFacilitys () {
      return Facility::all();
    }

    public function getParkings() {
        return Parking::all();
    }
}
