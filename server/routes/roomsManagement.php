<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Buildings;
use App\Http\Controllers\TuyaCloudProxy;
use App\Http\Controllers\InstallerAuditController;
use App\Http\Controllers\ControlDevices;
use App\Http\Controllers\DoorAccess;
use App\Http\Controllers\ProjectSettings;
use App\Http\Controllers\RoomInstallation;
use App\Http\Controllers\RoomTablets;

// Add Routes
Route::post('/addbuilding',[Buildings::class,'addbuilding'])->middleware('token:staff');

Route::post('/addfloorrooms',[Buildings::class,'addFloorRooms'])->middleware('token:staff');

Route::post('/addOneRoom',[Buildings::class,'addOneRoom'])->middleware('token:staff,Admin,Reception');

Route::post('/loginRoom',[RoomTablets::class,'loginRoom'])->middleware('token:room');

Route::post('/logoutRoom',[RoomTablets::class,'logoutRoom'])->middleware('token:room');

Route::post('/addonefloor',[Buildings::class,'addOneFloor'])->middleware('token:staff');

Route::post('/addSuite',[Buildings::class,'addSuite'])->middleware('token:staff');

Route::post('/addClientDoorOpen',[DoorAccess::class,'addClientDoorOpen'])->middleware('token:staff|guest');
Route::post('addClientDoorOpenRecord',[DoorAccess::class,'addClientDoorOpenRecord'])->middleware('token:staff|guest');
Route::post('addClientParkingOpenRecord',[DoorAccess::class,'addClientParkingOpenRecord'])->middleware('token:staff|guest');
Route::post('/addUserDoorOpen',[DoorAccess::class,'addUserDoorOpen'])->middleware('token:staff');

Route::post('addClientDoorOpenAndOpen',[DoorAccess::class,'addClientDoorOpenAndOpen'])->middleware('token:staff|guest');

Route::get('/addControlDevice',[ControlDevices::class,'addControlDevice'])->middleware('token:staff,Admin,Reception');

Route::post('/updateProjectPassword',[ProjectSettings::class,'updateProjectPassword'])->middleware('token:staff');

// Delete Routes
Route::post('/deletebuilding',[Buildings::class,'deleteBuilding'])->middleware('token:staff');

Route::post('/deletefloorandrooms',[Buildings::class,'deleteFloorAndRooms'])->middleware('token:staff');

Route::post('/deleteroom',[Buildings::class,'deleteRoom'])->middleware('token:staff');

Route::delete('/deleteSuite',[Buildings::class,'deleteSuite'])->middleware('token:staff');

Route::match(['post','delete'],'/deleteroomtype',[Buildings::class,'deleteRoomType'])->middleware('token:staff'); 
Route::post('/addRoomType',[Buildings::class,'addRoomType'])->middleware('token:staff,Admin,Reception');
Route::post('/modifyRoomType',[Buildings::class,'modifyRoomType'])->middleware('token:staff,Admin,Reception');

Route::post('/deleteControlDevice',[ControlDevices::class,'deleteControlDevice'])->middleware('token:staff,Admin,Reception');

// Get Routes
Route::get('/getbuildings',[Buildings::class,'getBuildings'])->middleware('token:staff|device|room|guest|facility');

Route::get('/getfloors',[Buildings::class,'getFloors'])->middleware('token:staff|device|room|guest|facility');

Route::get('/getRooms',[Buildings::class,'getRooms'])->middleware('token:staff|device|facility');

Route::post('/getRoomByNumber',[Buildings::class,'getRoomByNumber'])->middleware('token:staff|device|room|guest');

Route::post('/getRoomsForControllDevice',[ControlDevices::class,'getRoomsForControllDevice'])->middleware('token:device');

Route::post('/getRoomByRoomNumber',[Buildings::class,'getRoomByRoomNumber'])->middleware('token:staff');

Route::post('/getReservationRooms',[Buildings::class,'getReservationRooms'])->middleware('token:staff|device|room|guest');

Route::get('/getSuites',[Buildings::class,'getSuites'])->middleware('token:staff|device');

Route::get('/getRoomTypes',[Buildings::class,'getRoomTypes'])->middleware('token:staff|device|room|guest|facility');

Route::get('/getFloorRooms',[Buildings::class,'getFloorRooms'])->middleware('token:staff|device');  

Route::get('/getFloorSuites',[Buildings::class,'getFloorSuites'])->middleware('token:staff|device'); 

Route::get('/getBuildingFloors',[Buildings::class,'getBuildingFloors'])->middleware('token:staff|device|room|guest|facility');  

Route::get('/getBuildingRooms',[Buildings::class,'getBuildingRooms'])->middleware('token:staff|device');

Route::get('/getServerDevices',[ControlDevices::class,'getServerDevices'])->middleware('token:staff,Admin,Reception'); 

Route::post('getServerDeviceById',[ControlDevices::class,'getServerDeviceById'])->middleware('token:device');
 
Route::get('/getProjectVariables',[ProjectSettings::class,'getProjectVariables'])->middleware('token:staff|device|room|guest|facility,upcoming');

Route::post('/setRoomLockId',[Buildings::class,'setRoomLockId'])->middleware('token:staff,Admin,Reception');

Route::post('/modifyBuilding',[Buildings::class,'modifyBuilding'])->middleware('token:staff');

Route::post('modifyRoom',[Buildings::class,'modifyRoom'])->middleware('token:staff');

Route::post('/modifyRoomFirebaseToken',[RoomTablets::class,'modifyRoomFirebaseToken'])->middleware('token:room');

Route::post('/modifyServerDeviceActive',[ControlDevices::class,'modifyServerDeviceActive'])->middleware('token:staff');

Route::post('/modifyServerDeviceRooms',[ControlDevices::class,'modifyServerDeviceRooms'])->middleware('token:staff');

Route::post('/modifyServerDeviceFirebaseToken',[ControlDevices::class,'modifyServerDeviceFirebaseToken'])->middleware('token:device');

Route::post('/modifyServerDeviceFirebaseStatus',[ControlDevices::class,'modifyServerDeviceFirebaseStatus'])->middleware('token:device');

Route::post('/modifyRoomPowerSwitchInstalled',[RoomInstallation::class,'modifyRoomPowerSwitchInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsPowerSwitchInstalled',[RoomInstallation::class,'modifyRoomsPowerSwitchInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomDoorSensorInstalled',[RoomInstallation::class,'modifyRoomDoorSensorInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsDoorSensorInstalled',[RoomInstallation::class,'modifyRoomsDoorSensorInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomMotionSensorInstalled',[RoomInstallation::class,'modifyRoomMotionSensorInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsMotionSensorInstalled',[RoomInstallation::class,'modifyRoomsMotionSensorInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomThermostatInstalled',[RoomInstallation::class,'modifyRoomThermostatInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsThermostatInstalled',[RoomInstallation::class,'modifyRoomsThermostatInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomCurtainInstalled',[RoomInstallation::class,'modifyRoomCurtainInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsCurtainInstalled',[RoomInstallation::class,'modifyRoomsCurtainInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomGatewayInstalled',[RoomInstallation::class,'modifyRoomGatewayInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsGatewayInstalled',[RoomInstallation::class,'modifyRoomsGatewayInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomServiceSwitchInstalled',[RoomInstallation::class,'modifyRoomServiceSwitchInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsServiceSwitchInstalled',[RoomInstallation::class,'modifyRoomsServiceSwitchInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomSwitch1Installed',[RoomInstallation::class,'modifyRoomSwitch1Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch1Installed',[RoomInstallation::class,'modifyRoomsSwitch1Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomSwitch2Installed',[RoomInstallation::class,'modifyRoomSwitch2Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch2Installed',[RoomInstallation::class,'modifyRoomsSwitch2Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomSwitch3Installed',[RoomInstallation::class,'modifyRoomSwitch3Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch3Installed',[RoomInstallation::class,'modifyRoomsSwitch3Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomSwitch4Installed',[RoomInstallation::class,'modifyRoomSwitch4Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch4Installed',[RoomInstallation::class,'modifyRoomsSwitch4Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch5Installed',[RoomInstallation::class,'modifyRoomsSwitch5Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch6Installed',[RoomInstallation::class,'modifyRoomsSwitch6Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch7Installed',[RoomInstallation::class,'modifyRoomsSwitch7Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsSwitch8Installed',[RoomInstallation::class,'modifyRoomsSwitch8Installed'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('/modifyRoomsLockInstalled',[RoomInstallation::class,'modifyRoomsLockInstalled'])->middleware('token:staff,Admin,Reception,Installer');

Route::post('hmacSha265',[DoorAccess::class,'hmacSha265'])->middleware('token:staff|device|room|guest|facility');

// what the app of the installer did itself (the smart home SDK, the database): the server writes it down
Route::post('/installerAudit',[InstallerAuditController::class,'report'])->middleware(['token:staff,Admin,Installer','throttle:240,1']);
// the calls of the app that programs the devices to the cloud of the smart home: the server signs them
Route::post('/tuyaProxy',[TuyaCloudProxy::class,'call'])->middleware(['token:device|staff,Admin,Installer','throttle:240,1']);
Route::post('getTuyaToken',[DoorAccess::class,'getTuyaToken'])->middleware('token:staff|guest');
Route::post('getTuyaTicket',[DoorAccess::class,'getTuyaTicket'])->middleware('token:staff|guest');
Route::post('unlockWithoutPassword',[DoorAccess::class,'unlockWithoutPassword'])->middleware('token:staff|guest');
Route::post('/resetControlDeviceToken',[ControlDevices::class,'resetControlDeviceToken'])->middleware('token:staff,Admin,Reception');
Route::post('/issueRoomToken',[RoomTablets::class,'issueRoomToken'])->middleware('token:staff,Admin,Reception');
Route::post('/unpairRoom',[RoomTablets::class,'unpairRoom'])->middleware('token:staff,Admin,Reception');
// the tablet of a room: pairs once with the enrollment secret of the hotel, then renews its own tokens
Route::post('/pairRoom',[RoomTablets::class,'pairRoom'])->middleware('throttle:10,1');
Route::post('/refreshRoomToken',[RoomTablets::class,'refreshRoomToken'])->middleware('throttle:30,1');
Route::post('/unpairControlDevice',[ControlDevices::class,'unpairControlDevice'])->middleware('token:staff,Admin,Reception');
// a control device: pairs once with the enrollment secret of the hotel, then renews its own tokens
Route::post('/pairControlDevice',[ControlDevices::class,'pairControlDevice'])->middleware('throttle:10,1');
Route::post('/refreshControlDeviceToken',[ControlDevices::class,'refreshControlDeviceToken'])->middleware('throttle:30,1');

// The Android apps (docs/android-apps.md): the account of the smart home cloud of the hotel, a door opened by the server, the Firebase token of a control device.
Route::post('/getSmartHomeAccount',[DoorAccess::class,'getSmartHomeAccount'])->middleware('token:device|staff,Admin,Installer,Service,Cleanup,Laundry,RoomService');
Route::post('/unlockRoomDoor',[DoorAccess::class,'unlockRoomDoor'])->middleware('token:device|staff');
Route::post('/deviceFirebaseToken',[ControlDevices::class,'deviceFirebaseToken'])->middleware(['token:device','throttle:30,1']);
