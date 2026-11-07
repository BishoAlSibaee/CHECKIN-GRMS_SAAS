<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Elevators;


Route::post('/addElevator',[Elevators::class,'addElevator'])->middleware('token:staff,Admin,Reception');
Route::post('/updateElevator',[Elevators::class,'updateElevator'])->middleware('token:staff,Admin,Reception');
Route::post('/deleteElevator',[Elevators::class,'deleteElevator'])->middleware('token:staff,Admin,Reception');
Route::post('/addElevatorPermissions',[Elevators::class,'addElevatorPermissions'])->middleware('token:staff,Admin,Reception');
Route::post('/editElevatorPermissions',[Elevators::class,'editElevatorPermissions'])->middleware('token:staff,Admin,Reception');
Route::get('/getElevators',[Elevators::class,'getElevators'])->middleware('token:staff|device|room|guest|facility');
Route::post('/getElevatorPermissionByElevatorId',[Elevators::class,'getElevatorPermissionByElevatorId'])->middleware('token:staff|device|room|guest|facility');  
Route::get('/getElevatorsForApp',[Elevators::class,'getElevatorsForApp'])->middleware('token:staff|device|room|guest|facility');  
Route::post('/testDelete',[Elevators::class,'testDelete'])->middleware('token:staff,Admin,Reception');
Route::get('getElevatorFloors',[Elevators::class,'getElevatorFloors'])->middleware('token:staff|device|room|guest|facility');