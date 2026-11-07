<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FacilityMenus;
use App\Http\Controllers\FacilityOrders;
use App\Http\Controllers\FacilityUsers;
use App\Http\Controllers\Facilitys;

Route::post('addfacility',[Facilitys::class,'addFacility'])->middleware('token:staff');
Route::post('addParking',[Facilitys::class,'addParking'])->middleware('token:staff,Admin,Reception');

Route::post('addfacilitytype',[Facilitys::class,'addFacilityType'])->middleware('token:staff');

Route::post('/addRestaurantOrder',[FacilityOrders::class,'addRestaurantOrder'])->middleware('token:room|guest|facility');

Route::post('/loginFacilityUser',[FacilityUsers::class,'loginFacilityUser'])->middleware('throttle:20,1');
Route::post('/changeFacilityUserPassword',[FacilityUsers::class,'changeFacilityUserPassword'])->middleware('throttle:10,1');
Route::post('/resetFacilityUserPassword',[FacilityUsers::class,'resetFacilityUserPassword'])->middleware('throttle:10,1')->middleware('token:staff,Admin,Reception');

Route::post('/firebaseToken',[FacilityUsers::class,'firebaseToken'])->middleware(['token:facility','throttle:30,1']);
Route::post('/setFacilityUserToken',[FacilityUsers::class,'setFacilityUserToken'])->middleware('token:facility');

Route::post('/getRestOrders',[FacilityOrders::class,'getRestOrders'])->middleware('token:facility|staff,Admin,Reception');
Route::post('getRestOrder',[FacilityOrders::class,'getRestOrder'])->middleware('token:facility|staff,Admin,Reception');

Route::post('/getRestOrderItems',[FacilityOrders::class,'getRestOrderItems'])->middleware('token:facility|staff,Admin,Reception');

Route::post('/cancelOtherInvoice',[FacilityOrders::class,'cancelOtherInvoice'])->middleware('token:staff,Admin,Reception');
Route::post('/cancelRestOrder',[FacilityOrders::class,'cancelRestOrder'])->middleware('token:facility|room|guest|staff,Admin,Reception');
Route::post('/finishRestOrder',[FacilityOrders::class,'finishRestOrder'])->middleware('token:facility|staff,Admin,Reception');

Route::get('getfacilitys',[Facilitys::class,'getFacilitys']);

Route::get('getfacilitytypes',[Facilitys::class,'getFacilityTypes']);

Route::post('/getRestaurantMenues',[FacilityMenus::class,'getRestaurantMenues'])->middleware('token:staff');

Route::post('/getRestaurantMenuesForRoom',[FacilityMenus::class,'getRestaurantMenuesForRoom'])->middleware('token:room|guest|facility');

Route::post('/getLaundryItems',[FacilityMenus::class,'getLaundryItems'])->middleware('token:staff');

Route::post('/getLaundryItemsRoomDevice',[FacilityMenus::class,'getLaundryItemsRoomDevice'])->middleware('token:room|guest|facility');

Route::post('/getCoffeeShopMenues',[FacilityMenus::class,'getCoffeeShopMenues'])->middleware('token:staff');

Route::post('/getCoffeeShopMenuesForRoom',[FacilityMenus::class,'getCoffeeShopMenuesForRoom'])->middleware('token:room|guest|facility');

Route::post('/getRestaurantMenueMeals',[FacilityMenus::class,'getRestaurantMenueMeals'])->middleware('token:staff');

Route::post('/getRestaurantMenueMealsForRoom',[FacilityMenus::class,'getRestaurantMenueMealsForRoom'])->middleware('token:room|guest|facility');

Route::post('/getCoffeShopMenueMeals',[FacilityMenus::class,'getCoffeShopMenueMeals'])->middleware('token:staff');

Route::post('/getCoffeShopMenueMealsForRoom',[FacilityMenus::class,'getCoffeShopMenueMealsForRoom'])->middleware('token:room|guest|facility');

Route::post('/getOtherInvoices',[FacilityOrders::class,'getOtherInvoices'])->middleware('token:staff');

Route::post('/getFacilityInvoices',[FacilityOrders::class,'getFacilityInvoices'])->middleware('token:staff');
Route::get('getParkings',[Facilitys::class,'getParkings'])->middleware('token:staff|facility|room|guest');




Route::post('/addRestaurantMenu',[FacilityMenus::class,'addRestaurantMenu'])->middleware('token:staff');

Route::post('/addCoffeeShopMenu',[FacilityMenus::class,'addCoffeeShopMenu'])->middleware('token:staff');

Route::post('/addRestaurantMenuMeal',[FacilityMenus::class,'addRestaurantMenuMeal'])->middleware('token:staff');

Route::post('/addOtherInvoice',[FacilityOrders::class,'addOtherInvoice'])->middleware('token:staff');

Route::post('/addLaundryItem',[FacilityMenus::class,'addLaundryItem'])->middleware('token:staff');

Route::post('/addCoffeshopMenuMeal',[FacilityMenus::class,'addCoffeshopMenuMeal'])->middleware('token:staff');

Route::post('/deleteMeal',[FacilityMenus::class,'deleteMeal'])->middleware('token:staff');

Route::post('/deleteCoffeeshopMeal',[FacilityMenus::class,'deleteCoffeeshopMeal'])->middleware('token:staff');

Route::post('/deleteCoffeeshopMenue',[FacilityMenus::class,'deleteCoffeeshopMenue'])->middleware('token:staff');

Route::post('/deleteLaundryItem',[FacilityMenus::class,'deleteLaundryItem'])->middleware('token:staff');

Route::post('/deleteMenue',[FacilityMenus::class,'deleteMenue'])->middleware('token:staff');

Route::post('/modifyMeal',[FacilityMenus::class,'modifyMeal'])->middleware('token:staff');

Route::post('/modifyCoffeeshopMeal',[FacilityMenus::class,'modifyCoffeeshopMeal'])->middleware('token:staff');

Route::post('/modifyLaundryItem',[FacilityMenus::class,'modifyLaundryItem'])->middleware('token:staff');