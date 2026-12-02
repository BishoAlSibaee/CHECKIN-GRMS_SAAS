<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Cards;
use App\Http\Controllers\GuestAuth;
use App\Http\Controllers\GuestAssistantController;
use App\Http\Controllers\HotelSettings;
use App\Http\Controllers\Reports;
use App\Http\Controllers\Activations;
use App\Http\Controllers\PmsReview;
use App\Http\Controllers\Reservations;
use App\Http\Controllers\RoomMoves;
use App\Http\Controllers\RoomControl;
use App\Http\Controllers\ServiceOrders;

Route::post('/addClient',[Reservations::class,'addClient'])->middleware('token:staff');

Route::post('/addRoomReservation',[Reservations::class,'addRoomReservation'])->middleware(['token:staff','pms:owned']); 

Route::post('/addSuiteReservation',[Reservations::class,'addSuiteReservation'])->middleware(['token:staff','pms:owned']);

Route::post('/extendStay',[Reservations::class,'extendStay'])->middleware(['token:staff,Admin,Reception','pms:owned']);

Route::post('login',[GuestAuth::class,'login'])->middleware('throttle:20,1');
Route::post('resendGuestCode',[GuestAuth::class,'resendGuestCode'])->middleware('throttle:10,1');
Route::post('guestFirebaseToken',[GuestAuth::class,'firebaseToken'])->middleware(['token:guest','throttle:30,1']);
Route::post('rateStay',[GuestAuth::class,'rateStay'])->middleware('token:guest');
Route::post('guestAssistant',[GuestAssistantController::class,'chat'])->middleware(['token:guest','throttle:20,1']);
Route::get('getAssistantSettings',[GuestAssistantController::class,'getSettings'])->middleware('token:staff');
Route::post('setAssistantSettings',[GuestAssistantController::class,'setSettings'])->middleware('token:staff,Admin');
Route::get('getAssistantUsage',[GuestAssistantController::class,'usage'])->middleware('token:staff,Admin');
Route::get('getAverageRating',[GuestAuth::class,'getAverageRating'])->middleware('token:staff');
Route::post('checkReservationValidity',[Reservations::class,'checkReservationValidity'])->middleware('token:guest,upcoming');

Route::post('sendClientMessage',[Reservations::class,'sendClientMessage'])->middleware('token:staff');


Route::get('/getServiceUsers',[Reservations::class,'getServiceUsers'])->middleware('token:staff');

Route::get('/getUpcomingReservations',[Reservations::class,'getUpcomingReservations'])->middleware('token:staff');
Route::post('/cancelUpcomingReservation',[Reservations::class,'cancelUpcomingReservation'])->middleware(['token:staff,Admin,Reception','pms:owned']);
Route::get('/getPmsReview',[PmsReview::class,'getPmsReview'])->middleware('token:staff,Admin,Reception');
Route::post('/reviewPmsItem',[PmsReview::class,'reviewPmsItem'])->middleware('token:staff,Admin,Reception');
Route::post('/activateReservation',[Activations::class,'activateReservation'])->middleware(['token:staff,Admin,Reception','pms:owned']);

Route::post('/moveRoom',[RoomMoves::class,'moveRoom'])->middleware(['token:staff,Admin,Reception','pms:owned']);

Route::post('/checkoutReservation',[Reservations::class,'checkoutReservation'])->middleware(['token:staff','pms:owned']);

Route::post('/prepareRoom',[RoomControl::class,'prepareRoom'])->middleware('token:staff');

Route::post('/setRoomOutOfService',[RoomControl::class,'setRoomOutOfService'])->middleware('token:staff');

Route::post('/setRoomOnlineOrOffline',[RoomControl::class,'setRoomOnlineOrOffline'])->middleware('token:room|device');

Route::post('/getRoomId',[RoomControl::class,'getRoomId'])->middleware('token:staff');

Route::post('/getRoomReservation',[Reservations::class,'getRoomReservation'])->middleware('token:staff|device|room|guest');

Route::post('/getSuiteReservation',[Reservations::class,'getSuiteReservation'])->middleware('token:staff|device|room|guest');

Route::post('/poweronRoom',[RoomControl::class,'poweronRoom'])->middleware('token:staff');

Route::post('/powerOffRoom',[RoomControl::class,'powerOffRoom'])->middleware('token:staff');

Route::post('/powerByCardRoom',[RoomControl::class,'powerByCardRoom'])->middleware('token:staff'); 

Route::post('/sendMessageToRooms',[RoomControl::class,'sendMessageToRooms'])->middleware('token:staff');

Route::post('/addCleanupOrder',[ServiceOrders::class,'addCleanupOrder'])->middleware('token:staff');

Route::post('/addSOSOrder',[ServiceOrders::class,'addSOSOrder'])->middleware('token:room');

Route::post('/addCleanupOrderControlDevice1',[ServiceOrders::class,'addCleanupOrderControlDevice'])->middleware('token:device');
Route::post('/addCleanupOrderControlDevice2',[ServiceOrders::class,'addCleanupOrderControlDevice'])->middleware('token:device');
Route::post('/addCleanupOrderControlDevice3',[ServiceOrders::class,'addCleanupOrderControlDevice'])->middleware('token:device');
Route::post('/addCleanupOrderControlDevice4',[ServiceOrders::class,'addCleanupOrderControlDevice'])->middleware('token:device');
Route::post('/addCleanupOrderControlDevice5',[ServiceOrders::class,'addCleanupOrderControlDevice'])->middleware('token:device');

Route::post('/addLaundryOrder',[ServiceOrders::class,'addLaundryOrder'])->middleware('token:staff');

Route::post('/addLaundryOrderControlDevice1',[ServiceOrders::class,'addLaundryOrderControlDevice'])->middleware('token:device');
Route::post('/addLaundryOrderControlDevice2',[ServiceOrders::class,'addLaundryOrderControlDevice'])->middleware('token:device');
Route::post('/addLaundryOrderControlDevice3',[ServiceOrders::class,'addLaundryOrderControlDevice'])->middleware('token:device');
Route::post('/addLaundryOrderControlDevice4',[ServiceOrders::class,'addLaundryOrderControlDevice'])->middleware('token:device');
Route::post('/addLaundryOrderControlDevice5',[ServiceOrders::class,'addLaundryOrderControlDevice'])->middleware('token:device');

Route::post('/addRoomServiceOrder',[ServiceOrders::class,'addRoomServiceOrder'])->middleware('token:staff');

Route::post('/addSOSOrderControlDevice',[ServiceOrders::class,'addSOSOrderControlDevice'])->middleware('token:device');

Route::post('/addRoomServiceOrderRoomDevice',[ServiceOrders::class,'addRoomServiceOrderRoomDevice'])->middleware('token:room|guest');

Route::post('/addCheckoutOrder',[ServiceOrders::class,'addCheckoutOrder'])->middleware('token:staff');

Route::post('addCheckoutOrderControlDevice1',[ServiceOrders::class,'addCheckoutOrderControlDevice'])->middleware('token:device');
Route::post('addCheckoutOrderControlDevice2',[ServiceOrders::class,'addCheckoutOrderControlDevice'])->middleware('token:device');
Route::post('addCheckoutOrderControlDevice3',[ServiceOrders::class,'addCheckoutOrderControlDevice'])->middleware('token:device');
Route::post('addCheckoutOrderControlDevice4',[ServiceOrders::class,'addCheckoutOrderControlDevice'])->middleware('token:device');
Route::post('addCheckoutOrderControlDevice5',[ServiceOrders::class,'addCheckoutOrderControlDevice'])->middleware('token:device');

Route::post('/putRoomOnDNDMode',[ServiceOrders::class,'putRoomOnDNDMode'])->middleware('token:staff');

Route::post('putRoomOnDNDModeControlDevice1',[ServiceOrders::class,'putRoomOnDNDModeControlDevice'])->middleware('token:device');
Route::post('putRoomOnDNDModeControlDevice2',[ServiceOrders::class,'putRoomOnDNDModeControlDevice'])->middleware('token:device');
Route::post('putRoomOnDNDModeControlDevice3',[ServiceOrders::class,'putRoomOnDNDModeControlDevice'])->middleware('token:device');
Route::post('putRoomOnDNDModeControlDevice4',[ServiceOrders::class,'putRoomOnDNDModeControlDevice'])->middleware('token:device');
Route::post('putRoomOnDNDModeControlDevice5',[ServiceOrders::class,'putRoomOnDNDModeControlDevice'])->middleware('token:device');

Route::post('/finishServiceOrder',[ServiceOrders::class,'finishServiceOrder'])->middleware('token:staff');

Route::post('cancelServiceOrder',[ServiceOrders::class,'cancelServiceOrder'])->middleware('token:staff');

Route::post('/cancelServiceOrderControlDevice1',[ServiceOrders::class,'cancelServiceOrderControlDevice'])->middleware('token:device|guest');
Route::post('/cancelServiceOrderControlDevice2',[ServiceOrders::class,'cancelServiceOrderControlDevice'])->middleware('token:device');
Route::post('/cancelServiceOrderControlDevice3',[ServiceOrders::class,'cancelServiceOrderControlDevice'])->middleware('token:device');
Route::post('/cancelServiceOrderControlDevice4',[ServiceOrders::class,'cancelServiceOrderControlDevice'])->middleware('token:device');
Route::post('/cancelServiceOrderControlDevice5',[ServiceOrders::class,'cancelServiceOrderControlDevice'])->middleware('token:device');

Route::post('/cancelDNDOrderControlDevice1',[ServiceOrders::class,'cancelDNDOrderControlDevice'])->middleware('token:device');
Route::post('/cancelDNDOrderControlDevice2',[ServiceOrders::class,'cancelDNDOrderControlDevice'])->middleware('token:device');
Route::post('/cancelDNDOrderControlDevice3',[ServiceOrders::class,'cancelDNDOrderControlDevice'])->middleware('token:device');
Route::post('/cancelDNDOrderControlDevice4',[ServiceOrders::class,'cancelDNDOrderControlDevice'])->middleware('token:device');
Route::post('/cancelDNDOrderControlDevice5',[ServiceOrders::class,'cancelDNDOrderControlDevice'])->middleware('token:device');

Route::post('/setTemperatureSetPoint',[HotelSettings::class,'setTemperatureSetPoint'])->middleware('token:staff');

Route::post('/setACSenarioActive',[HotelSettings::class,'setACSenarioActive'])->middleware('token:staff');

Route::post('/setPowerScenarioActive',[HotelSettings::class,'setPowerScenarioActive'])->middleware('token:staff');
Route::post('/setPowerScenarioBookedOnly',[HotelSettings::class,'setPowerScenarioBookedOnly'])->middleware('token:staff');

Route::post('/setGuestAppActive',[HotelSettings::class,'setGuestAppActive'])->middleware('token:staff');

Route::post('setCheckoutTime',[HotelSettings::class,'setCheckoutTime'])->middleware('token:staff');
Route::post('setCheckinTime',[HotelSettings::class,'setCheckinTime'])->middleware('token:staff,Admin,Reception');

Route::post('/setCheckinModeActive',[HotelSettings::class,'setCheckinModeActive'])->middleware('token:staff');

Route::post('/setClientInPowerOff',[HotelSettings::class,'setClientInPowerOff'])->middleware('token:staff');

Route::post('/setPoweroffAfterHK',[HotelSettings::class,'setPoweroffAfterHK'])->middleware('token:staff');

Route::post('/setClientBackActions' , [HotelSettings::class,'setClientBackActions'])->middleware('token:staff');

Route::post('setHKPrepareTime',[HotelSettings::class,'setHKPrepareTime'])->middleware('token:staff');

Route::post('/setCheckinModeActions',[HotelSettings::class,'setCheckinModeActions'])->middleware('token:staff');

Route::post('/setCheckoutModeActions',[HotelSettings::class,'setCheckoutModeActions'])->middleware('token:staff');

Route::post('/setCheckoutModeActive',[HotelSettings::class,'setCheckoutModeActive'])->middleware('token:staff');

Route::post('/setSetPointInterval',[HotelSettings::class,'setSetPointInterval'])->middleware('token:staff');

Route::post('/setDoorsWarningInterval',[HotelSettings::class,'setDoorsWarningInterval'])->middleware('token:staff');

Route::post('/setWelcomeMessage',[HotelSettings::class,'setWelcomeMessage'])->middleware('token:staff');

Route::post('/setDoorOpenOrClosed',[RoomControl::class,'setDoorOpenOrClosed'])->middleware('token:room|device');

Route::post('/setPowerOnOrOff',[RoomControl::class,'setPowerOnOrOff'])->middleware('token:room|device');

Route::post('setClientInOrOut',[RoomControl::class,'setClientInOrOut'])->middleware('token:room|device');

Route::post('/setCheckinModeDuration',[HotelSettings::class,'setCheckinModeDuration'])->middleware('token:staff');

Route::post('/setCheckoutModeDuration',[HotelSettings::class,'setCheckoutModeDuration'])->middleware('token:staff');

Route::post('/setLogo' , [HotelSettings::class,'setLogo'])->middleware('token:staff');

Route::get('/getLogo',[HotelSettings::class,'getLogo']);

Route::post('/getDoorOpensByRoom',[Reports::class,'getDoorOpensByRoom'])->middleware('token:staff');  

Route::post('/getDoorOpensByUser',[Reports::class,'getDoorOpensByUser'])->middleware('token:staff');

Route::post('/getServiceOrdersByRoom',[Reports::class,'getServiceOrdersByRoom'])->middleware('token:staff');
Route::post('/getServiceOrdersByBuilding',[Reports::class,'getServiceOrdersByBuilding'])->middleware('token:staff');
Route::post('/getServiceOrdersByFloor',[Reports::class,'getServiceOrdersByFloor'])->middleware('token:staff');
Route::post('/getServiceOrdersByAll',[Reports::class,'getServiceOrdersByAll'])->middleware('token:staff');
Route::post('/getFacilityOrdersByBuilding',[Reports::class,'getFacilityOrdersByBuilding'])->middleware('token:staff');
Route::post('/getFacilityOrdersByFloor',[Reports::class,'getFacilityOrdersByFloor'])->middleware('token:staff');
Route::post('/getFacilityOrdersByAll',[Reports::class,'getFacilityOrdersByAll'])->middleware('token:staff');

Route::post('/getFacilityOrdersByRoom',[Reports::class,'getFacilityOrdersByRoom'])->middleware('token:staff');

Route::post('/getServiceOrdersBySuite',[Reports::class,'getServiceOrdersBySuite'])->middleware('token:staff');

Route::post('/getFacilityOrdersBySuite',[Reports::class,'getFacilityOrdersBySuite'])->middleware('token:staff');

Route::post('/getServiceOrdersByReservation',[Reports::class,'getServiceOrdersByReservation'])->middleware('token:staff'); 

Route::post('/getFacilityOrdersByReservation',[Reports::class,'getFacilityOrdersByReservation'])->middleware('token:staff');

Route::post('/getServiceOrdersByOrderType',[Reports::class,'getServiceOrdersByOrderType'])->middleware('token:staff');  

Route::post('/getServiceOrdersByClient',[Reports::class,'getServiceOrdersByClient'])->middleware('token:staff'); 

Route::post('getFacilityOrdersByClient' ,[Reports::class,'getFacilityOrdersByClient'])->middleware('token:staff');

Route::post('/searchReservationsByDate',[Reports::class,'searchReservationsByDate'])->middleware('token:staff');  

Route::post('/searchReservationsByRoomId',[Reports::class,'searchReservationsByRoomId'])->middleware('token:staff');  

Route::post('/searchClient',[Reservations::class,'searchClient'])->middleware('token:staff,Admin,Reception');

Route::post('/modifyClient',[Reservations::class,'modifyClient'])->middleware('token:staff');

Route::post('/searchReservationsByClientId',[Reports::class,'searchReservationsByClientId'])->middleware('token:staff');  

Route::post('/getOpenReservations',[Reports::class,'getOpenReservations'])->middleware('token:staff'); 

Route::post('/getClosedReservations',[Reports::class,'getClosedReservations'])->middleware('token:staff');   

Route::post('/getOpenCleanupOrders',[ServiceOrders::class,'getOpenCleanupOrders'])->middleware('token:staff'); 

Route::post('/getOpenCleanupOrdersCount',[ServiceOrders::class,'getOpenCleanupOrdersCount'])->middleware('token:staff'); 

Route::post('/getOpenLaundryOrders',[ServiceOrders::class,'getOpenLaundryOrders'])->middleware('token:staff');  

Route::post('/getOpenLaundryOrdersCount',[ServiceOrders::class,'getOpenLaundryOrdersCount'])->middleware('token:staff');  

Route::post('/getOpenRoomServiceOrders',[ServiceOrders::class,'getOpenRoomServiceOrders'])->middleware('token:staff'); 

Route::post('/getOpenRoomServiceOrdersCount',[ServiceOrders::class,'getOpenRoomServiceOrdersCount'])->middleware('token:staff'); 

Route::post('/getOpenCheckoutOrders',[ServiceOrders::class,'getOpenCheckoutOrders'])->middleware('token:staff');

Route::post('/getOpenCheckoutOrdersCount',[ServiceOrders::class,'getOpenCheckoutOrdersCount'])->middleware('token:staff');


//------------------------For Integration---------------------------------------
Route::post('/setReservationApi',[Reservations::class,'setReservationApi'])->middleware(['token:staff','pms:legacy']);
Route::post('/checkoutApi',[Reservations::class,'checkoutApi'])->middleware(['token:staff','pms:legacy']);
Route::post('/extendReservationApi',[Reservations::class,'extendReservationApi'])->middleware(['token:staff','pms:legacy']);
Route::post('/setRoomAvailableApi',[RoomControl::class,'setRoomAvailableApi'])->middleware(['token:staff','pms:legacy']);
Route::post('/setRoomOutOfServiceApi',[RoomControl::class,'setRoomOutOfServiceApi'])->middleware(['token:staff','pms:legacy']);
Route::get('getCardIssuer',[Cards::class,'getCardIssuer'])->middleware('token:staff,Admin,Reception');
Route::post('issueCard',[Cards::class,'issueCard'])->middleware('token:staff,Admin,Reception');
Route::get('readCard',[Cards::class,'readCard'])->middleware('token:staff,Admin,Reception');
Route::post('cancelCard',[Cards::class,'cancelCard'])->middleware('token:staff,Admin,Reception');
