<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Validator;
use App\Models\Elevator;
use App\Models\ElevatorPermission;
use App\Models\ElevatorFloor;
use App\Models\Building;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class Elevators extends Controller
{
    public function addElevator(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'number' => 'required|numeric',
            'buildingName' => 'required|string',
            'buildingNumber' => 'required|numeric',
        ]);
        if ($validator->fails()) {
            $result = ['result' => 'failed', 'project' => '', 'error' => $validator->errors()];
            return $result;
        }
        $checkElvNumber = Elevator::where('buildingNumber', $request->buildingNumber)->where('number', $request->number)->exists();
        if ($checkElvNumber) {
            return ['result' => 'error', 'error' => 'The elevator number already exists in this building.'];
        }
        // an elevator belongs to a building of this hotel
        $building = Building::where('buildingNo', $request->buildingNumber)->first();
        if (!$building) {
            return ['result' => 'failed', 'error' => 'There is no building with the number '.$request->buildingNumber.' in this hotel.'];
        }
        $data = $validator->validated();
        $data['building_id'] = $building->id;
        $elv = Elevator::create($data);
        return ['result' => 'success', 'error' => '', 'elevator' => $elv];
    }

    public function updateElevator(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|tenant_exists:elevators,id',
            'number' => 'required|tenant_unique:elevators,number,' . $request->id,
        ]);

        if ($validator->fails()) {
            return ['result' => 'failed', 'project' => '', 'error' => $validator->errors()];
        }

        $elv = Elevator::find($request->id);
        if (!$elv) {
            return ['result' => 'failed', 'error' => 'Elevator not found'];
        }
        $elv->number = $request->number;
        $elv->save();
        return ['result' => 'success', 'error' => ''];
    }

    public function deleteElevator(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|tenant_exists:elevators,id',
        ]);
        if ($validator->fails()) {
            return ['result' => 'failed', 'project' => '', 'error' => $validator->errors()];
        }
        $elv = Elevator::find($request->id);
        if (!$elv) {
            return ['result' => 'failed', 'error' => 'Elevator not found'];
        }
        DB::beginTransaction();
        try {
            $elvPerm = ElevatorPermission::where('elevator_id', '=', $request->id)->delete();
            $elv->delete();
            DB::commit();
            return ['result' => 'success', 'error' => ''];
        } catch (Exception $e) {
            DB::rollBack();
            return ['result' => 'error', 'error' => 'Something went wrong. Please try again.'];
        }
    }

    public function getElevators(Request $request)
    {
        return Elevator::all();
    }
    
    public function getElevatorsForApp()
    {
        $elevatorsRaw = Elevator::all();
    
        if ($elevatorsRaw->isEmpty()) {
            return [
                'result' => 'empty',
                'error' => 'There are no elevators defined in the system.',
                'permissions' => [],
                'elevators' => [],
                'buildings' => []
            ];
        }
    
        $allPermissions = ElevatorFloor::all();
        $elevators = $elevatorsRaw->map(function ($elevator) {
            $permissionIds = ElevatorPermission::where('elevator_id', $elevator->id)->pluck('permission_id');
            $permissions = ElevatorFloor::whereIn('id', $permissionIds)->select('id', 'code')->get();
            return [
                'id' => $elevator->id,
                'number' => $elevator->number,
                'buildingName' => $elevator->buildingName,
                'buildingNumber' => $elevator->buildingNumber,
                'permissions' => $permissions,
            ];
        });
    
        $buildings = Building::select("id", "buildingNo", "buildingName")->get();
    
        return [
            'result' => 'success',
            'error' => '',
            'permissions' => $allPermissions,
            'elevators' => $elevators,
            'buildings' => $buildings
        ];
    }

    
    // public function getElevatorsForApp()
    // {
    //     $elevators = Elevator::all();
    //     $buildings = Building::select("id", "buildingNo" , "buildingName")->get();
        
    //     if(count($elevators) > 0 || count($buildings) > 0){
    //     $elevatorFloors = ElevatorFloor::all();
    //     $permissionIds = ElevatorPermission::where('elevator_id', $request->elevator_id)->pluck('permission_id');
    //     $permissions = ElevatorFloor::whereIn('id', $permissionIds)->get(['id', 'code']);
    //         return [ 'status' => true, 'Elevators'=>$elevators , 'Buildings'=>$buildings , "ElevatorFloors"=>$elevatorFloors ]; 
    //     }else{
    //         return [ 'status' => false,'message' => 'No Elevators Found For This Hotel']; 
    //     }
    // }
    
    
    public function addElevatorPermissions(Request $request)
    {
        if (is_array($request->permission_id) && count($request->permission_id) > 0) {
            $validator = Validator::make($request->all(), [
                'permission_id' => 'required|array',
                'elevator_id' => 'required|tenant_exists:elevators,id',
            ]);
            if ($validator->fails()) {
                return ['result' => 'failed', 'error' => $validator->errors()];
            }
            DB::beginTransaction();
            try {
                ElevatorPermission::where('elevator_id', $request->elevator_id)->delete();
                $data = [];
                foreach ($request->permission_id as $permID) {
                    $data[] = [
                        'elevator_id' => $request->elevator_id,
                        'permission_id' => $permID,
                    ];
                }
                ElevatorPermission::insert($data);
                DB::commit();
                return ['result' => 'success', 'error' => ''];
            } catch (Exception $e) {
                DB::rollBack();
                return ['result' => 'error', 'error' => 'Something went wrong. Please try again.'];
            }
        } else {
            $validator = Validator::make($request->all(), [
                'elevator_id' => 'required|tenant_exists:elevators,id',
            ]);
            if ($validator->fails()) {
                return ['result' => 'failed', 'error' => $validator->errors()];
            }
            ElevatorPermission::where('elevator_id', $request->elevator_id)->delete();
            return ['result' => 'success', 'error' => ''];
        }
    }

    public function getElevatorPermissionByElevatorId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'elevator_id' => 'required|tenant_exists:elevators,id',
        ]);

        if ($validator->fails()) {
            return ['result' => 'failed', 'error' => $validator->errors()];
        }
        $elevatorFloors = ElevatorFloor::all();
        $permissionIds = ElevatorPermission::where('elevator_id', $request->elevator_id)->pluck('permission_id');
        $permissions = ElevatorFloor::whereIn('id', $permissionIds)->get(['id', 'code']);
        return ['result' => 'success', 'error' => '', 'permissions' => $permissions, 'elevatorFloors' => $elevatorFloors];
    }

    // the floors an elevator stops at, as a new list: permission is a list of floor ids (or ids separated by commas)
    public function editElevatorPermissions(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_elevator' => 'required|tenant_exists:elevators,id',
            'permission' => 'required',
        ]);

        if ($validator->fails()) {
            return ['result' => 'failed', 'project' => '', 'error' => $validator->errors()];
        }
        $ids = is_array($request->permission) ? $request->permission : array_filter(explode(',', (string) $request->permission), 'strlen');
        $ids = array_values(array_unique(array_map('intval', $ids)));
        DB::beginTransaction();
        try {
            ElevatorPermission::where('elevator_id', $request->id_elevator)->delete();
            if (count($ids) > 0) {
                ElevatorPermission::insert(array_map(function ($id) use ($request) {
                    return ['elevator_id' => $request->id_elevator, 'permission_id' => $id];
                }, $ids));
            }
            DB::commit();
            return ['result' => 'success', 'error' => ''];
        } catch (Exception $e) {
            DB::rollBack();
            return ['result' => 'error', 'error' => 'Something went wrong. Please try again.'];
        }
    }

    public function getElevatorFloors()
    {
        return ElevatorFloor::all();

    }

    public function testDelete()
    {
        $te = ElevatorPermission::all();
        return $te;
    }
}