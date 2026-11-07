<?php

namespace App\Http\Controllers;

use Exception;
use App\Support\Tenant;
use Illuminate\Http\Request;
use App\Models\Facility;
use App\Models\Restaurantmenue;
use App\Models\Coffeeshopmenue;
use App\Models\Restaurantitem;
use App\Models\Coffeeshopitem;
use App\Models\Laundryitem;
use Validator;

class FacilityMenus extends Controller
{
    public function addRestaurantMenu(Request $request) {
      $validator = Validator::make($request->all(),[
        'english_name' => 'required|max:50',
        'arabic_name' => 'required|max:50',
        'facility_id' => 'required|numeric',
        'image' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menue'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menue'=>'','error'=>'facility id unavailable'];
      }
      try {
          $menue = new Restaurantmenue();
          $menue->Hotel = Tenant::id();
          $menue->FacilityId = $request->facility_id ;
          $menue->name = $request->english_name ;
          $menue->arabicName = $request->arabic_name ;
          $image_path = $request->file('image')->store('images','public');
          $menue->photo = $this->URL.$image_path ;
          $menue->save();
          return ['result'=>'success','menue'=>$menue,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','menue'=>'','error'=>$e];
      }
    }

    public function addCoffeeShopMenu(Request $request) {
      $validator = Validator::make($request->all(),[
        'english_name' => 'required|max:50',
        'arabic_name' => 'required|max:50',
        'facility_id' => 'required|numeric',
        'image' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menue'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menue'=>'','error'=>'facility id unavailable'];
      }
      try {
          $menue = new Coffeeshopmenue();
          $menue->Hotel = Tenant::id();
          $menue->facility_id = $request->facility_id ;
          $menue->Name = $request->english_name ;
          $menue->arabicName = $request->arabic_name ;
          $image_path = $request->file('image')->store('images','public');
          $menue->photo = $this->URL.$image_path ;
          $menue->save();
          return ['result'=>'success','menue'=>$menue,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','menue'=>'','error'=>$e];
      }
    }

    public function addLaundryItem(Request $request) {
      $validator = Validator::make($request->all(),[
        'price' => 'required|max:50',
        'name' => 'required|max:50',
        'facility_id' => 'required|numeric',
        'icon' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','item'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','item'=>'','error'=>'facility id unavailable'];
      }
      try {
          $item = new Laundryitem();
          $item->Hotel = Tenant::id();
          $item->Facility = $request->facility_id ;
          $item->Name = $request->name ;
          $item->Price = $request->price ;
          $image_path = $request->file('icon')->store('images','public');
          $item->icon = $this->URL.$image_path ;
          $item->save();
          return ['result'=>'success','item'=>$item,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','item'=>'','error'=>$e];
      }
    }

    public function addRestaurantMenuMeal(Request $request) {
      $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
        'name' => 'required',
        'description' => 'required',
        'price' => 'required|numeric',
        'image'=>'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meal'=>'','error'=>'facility id unavailable'];
      }
      $menue = Restaurantmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meal'=>'','error'=>'menue id unavailable'];
      }
      try {
          $meal = new Restaurantitem();
          $meal->Hotel = Tenant::id();
          $meal->facility_id = $facility->id ;
          $meal->restaurantmenue_id = $menue->id ;
          $meal->menu = $menue->name ;
          $meal->name = $request->name ;
          $meal->desc = $request->description ;
          $meal->price = $request->price ;
          $meal->descount = 0 ;
          $image_path = $request->file('image')->store('images','public');
          $meal->photo = $this->URL.$image_path ;
          $meal->save();
          return ['result'=>'success','meal'=>$meal,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','meal'=>'','error'=>$e];
      }
    }

    public function addCoffeshopMenuMeal(Request $request) {
      $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
        'name' => 'required',
        'description' => 'required',
        'price' => 'required|numeric',
        'image'=>'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meal'=>'','error'=>'facility id unavailable'];
      }
      $menue = Coffeeshopmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meal'=>'','error'=>'menue id unavailable'];
      }
      try {
          $meal = new Coffeeshopitem();
          $meal->Hotel = Tenant::id();
          $meal->facility_id = $facility->id ;
          $meal->coffeeshopmenue_id = $menue->id ;
          $meal->Menu = $menue->Name ;
          $meal->Name = $request->name ;
          $meal->Desc = $request->description ;
          $meal->Price = $request->price ;
          $meal->Discount = 0 ;
          $image_path = $request->file('image')->store('images','public');
          $meal->photo = $this->URL.$image_path ;
          $meal->save();
          return ['result'=>'success','meal'=>$meal,'error'=>''];
      }
      catch(Exception $e) {
          return ['result'=>'failed','meal'=>'','error'=>$e];
      }
    }

    public function getRestaurantMenues(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menues'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menues'=>'','error'=>'facility id unavailable'];
      }
      $menues = Restaurantmenue::where('FacilityId',$facility->id)->get();
      if ($menues == null || count($menues) == 0) {
          return ['result'=>'success','menues'=>'','error'=>'no menues for facility '.$facility->Name];
      }
      return ['result'=>'success','menues'=>$menues,'error'=>''];
    }

    public function getRestaurantMenuesForRoom(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menues'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menues'=>'','error'=>'facility id unavailable'];
      }
      $menues = Restaurantmenue::where('FacilityId',$facility->id)->get();
      if ($menues == null || count($menues) == 0) {
          return ['result'=>'success','menues'=>'','error'=>'no menues for facility '.$facility->Name];
      }
      return ['result'=>'success','menues'=>$menues,'error'=>''];
    }

    public function getCoffeeShopMenues(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menues'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menues'=>'','error'=>'facility id unavailable'];
      }
      $menues = Coffeeshopmenue::where('facility_id',$facility->id)->get();
      if ($menues == null || count($menues) == 0) {
          return ['result'=>'success','menues'=>'','error'=>'no menues for facility '.$facility->Name];
      }
      return ['result'=>'success','menues'=>$menues,'error'=>''];
    }

    public function getCoffeeShopMenuesForRoom(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menues'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','menues'=>'','error'=>'facility id unavailable'];
      }
      $menues = Coffeeshopmenue::where('facility_id',$facility->id)->get();
      if ($menues == null || count($menues) == 0) {
          return ['result'=>'success','menues'=>'','error'=>'no menues for facility '.$facility->Name];
      }
      return ['result'=>'success','menues'=>$menues,'error'=>''];
    }

    public function getLaundryItems(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','items'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','items'=>'','error'=>'facility id unavailable'];
      }
      $items = Laundryitem::where('Facility',$facility->id)->get();
      if ($items == null || count($items) == 0) {
          return ['result'=>'success','items'=>'','error'=>'no items for facility '.$facility->Name];
      }
      return ['result'=>'success','items'=>$items,'error'=>''];
    }

    public function getLaundryItemsRoomDevice(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','items'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','items'=>'','error'=>'facility id unavailable'];
      }
      $items = Laundryitem::where('Facility',$facility->id)->get();
      if ($items == null || count($items) == 0) {
          return ['result'=>'success','items'=>'','error'=>'no items for facility '.$facility->Name];
      }
      return ['result'=>'success','items'=>$items,'error'=>''];
    }

    public function getRestaurantMenueMeals(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meals'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meals'=>'','error'=>'facility id unavailable'];
      }
      $menue = Restaurantmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meals'=>'','error'=>'menue id unavailable'];
      }
      $meals = Restaurantitem::where('facility_id',$facility->id)->where('restaurantmenue_id',$menue->id)->get();
      if ($meals == null || count($meals) == 0) {
          return ['result'=>'success','meals'=>'','error'=>'no meals for menue '.$menue->name];
      }
      return ['result'=>'success','meals'=>$meals,'error'=>''];
    }

    public function getRestaurantMenueMealsForRoom(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meals'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meals'=>'','error'=>'facility id unavailable'];
      }
      $menue = Restaurantmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meals'=>'','error'=>'menue id unavailable'];
      }
      $meals = Restaurantitem::where('facility_id',$facility->id)->where('restaurantmenue_id',$menue->id)->get();
      if ($meals == null || count($meals) == 0) {
          return ['result'=>'success','meals'=>'','error'=>'no meals for menue '.$menue->name];
      }
      return ['result'=>'success','meals'=>$meals,'error'=>''];
    }

    public function getCoffeShopMenueMeals(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meals'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meals'=>'','error'=>'facility id unavailable'];
      }
      $menue = Coffeeshopmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meals'=>'','error'=>'menue id unavailable'];
      }
      $meals = Coffeeshopitem::where('facility_id',$facility->id)->where('coffeeshopmenue_id',$menue->id)->get();
      if ($meals == null || count($meals) == 0) {
          return ['result'=>'success','meals'=>'','error'=>'no meals for menue '.$menue->name];
      }
      return ['result'=>'success','meals'=>$meals,'error'=>''];
    }

    public function getCoffeShopMenueMealsForRoom(Request $request) {
        $validator = Validator::make($request->all(),[
        'facility_id' => 'required|numeric',
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meals'=>'','error'=>$validator->errors()];
      }
      $facility = Facility::find($request->facility_id);
      if ($facility == null) {
          return ['result'=>'failed','meals'=>'','error'=>'facility id unavailable'];
      }
      $menue = Coffeeshopmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','meals'=>'','error'=>'menue id unavailable'];
      }
      $meals = Coffeeshopitem::where('facility_id',$facility->id)->where('coffeeshopmenue_id',$menue->id)->get();
      if ($meals == null || count($meals) == 0) {
          return ['result'=>'success','meals'=>'','error'=>'no meals for menue '.$menue->name];
      }
      return ['result'=>'success','meals'=>$meals,'error'=>''];
    }

    // delete functions
    
    public function deleteMeal(Request $request) {
        $validator = Validator::make($request->all(),[
        'meal_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $meal = Restaurantitem::find($request->meal_id);
      if ($meal == null) {
          return ['result'=>'failed','meal'=>'','error'=>'meal id is unavailable'];
      }
      try{
          $meal->delete();
          return ['result'=>'success','meal'=>'deleted','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','meal'=>'','error'=>$e];
      }
    }

    public function deleteMenue(Request $request) {
        $validator = Validator::make($request->all(),[
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menue'=>'','error'=>$validator->errors()];
      }
      $menue = Restaurantmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','menue'=>'','error'=>'menue id is unavailable'];
      }
      $meals = Restaurantitem::where('restaurantmenue_id',$menue->id)->get();
      try{
          for ($i=0;$i<count($meals);$i++) {
              $meals[$i]->delete();
          }
          $menue->delete();
          return ['result'=>'success','menue'=>'deleted','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','menue'=>'','error'=>$e];
      }
    }

    public function deleteLaundryItem(Request $request) {
        $validator = Validator::make($request->all(),[
        'item_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','item'=>'','error'=>$validator->errors()];
      }
      $item = Laundryitem::find($request->item_id);
      if ($item == null) {
          return ['result'=>'failed','item'=>'','error'=>'item id is unavailable'];
      }
      try{
          $item->delete();
          return ['result'=>'success','item'=>'deleted','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','item'=>'','error'=>$e];
      }
    }

    public function deleteCoffeeshopMeal(Request $request) {
        $validator = Validator::make($request->all(),[
        'meal_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $meal = Coffeeshopitem::find($request->meal_id);
      if ($meal == null) {
          return ['result'=>'failed','meal'=>'','error'=>'meal id is unavailable'];
      }
      try{
          $meal->delete();
          return ['result'=>'success','meal'=>'deleted','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','meal'=>'','error'=>$e];
      }
    }

    public function deleteCoffeeshopMenue(Request $request) {
        $validator = Validator::make($request->all(),[
        'menue_id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','menue'=>'','error'=>$validator->errors()];
      }
      $menue = Coffeeshopmenue::find($request->menue_id);
      if ($menue == null) {
          return ['result'=>'failed','menue'=>'','error'=>'menue id is unavailable'];
      }
      $meals = Coffeeshopitem::where('coffeeshopmenue_id',$menue->id)->get();
      try{
          for ($i=0;$i<count($meals);$i++) {
              $meals[$i]->delete();
          }
          $menue->delete();
          return ['result'=>'success','menue'=>'deleted','error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','menue'=>'','error'=>$e];
      }
    }

    // modify function 
    
    public function modifyMeal(Request $request) {
        $params = [];
        if (empty($request->new_name) == false && $request->new_name != 'undefined') {
            $params['new_name'] = 'string|min:2';
        }
        if (empty($request->new_desc) == false && $request->new_desc != 'undefined') {
            $params['new_desc'] = 'string|min:2';
        }
        if (empty($request->new_price) == false && $request->new_price != 'undefined') {
            $params['new_price'] = 'numeric';
        }
        $params['meal_id'] = 'required|numeric' ;
        $validator = Validator::make($request->all(),$params);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $meal = Restaurantitem::find($request->meal_id);
      if ($meal == null) {
          return ['result'=>'failed','meal'=>'','error'=>'meal id is unavailable'];
      }
      if ($request->new_name != null && $request->new_name != 'undefined') {
          $meal->name = $request->new_name;
      }
      if ($request->new_price != null && $request->new_price != 'undefined') {
          $meal->price = $request->new_price;
      }
      if ($request->new_desc != null && $request->new_desc != 'undefined') {
          $meal->desc = $request->new_desc;
      }
      if ($meal->save()) {
          return ['result'=>'success','meal'=>$meal,'error'=>''];
      }
      else {
          return ['result'=>'failed','meal'=>'','error'=>'unable to save changes'];
      }
    }

    public function modifyCoffeeshopMeal(Request $request) {
        $params = [];
        if (empty($request->new_name) == false && $request->new_name != 'undefined') {
            $params['new_name'] = 'string|min:2';
        }
        if (empty($request->new_desc) == false && $request->new_desc != 'undefined') {
            $params['new_desc'] = 'string|min:2';
        }
        if (empty($request->new_price) == false && $request->new_price != 'undefined') {
            $params['new_price'] = 'numeric';
        }
        $params['meal_id'] = 'required|numeric' ;
        $validator = Validator::make($request->all(),$params);
      if ($validator->fails())  {
        return ['result'=>'failed','meal'=>'','error'=>$validator->errors()];
      }
      $meal = Coffeeshopitem::find($request->meal_id);
      if ($meal == null) {
          return ['result'=>'failed','meal'=>'','error'=>'meal id is unavailable'];
      }
      if ($request->new_name != null && $request->new_name != 'undefined') {
          $meal->Name = $request->new_name;
      }
      if ($request->new_price != null && $request->new_price != 'undefined') {
          $meal->Price = $request->new_price;
      }
      if ($request->new_desc != null && $request->new_desc != 'undefined') {
          $meal->Desc = $request->new_desc;
      }
      if ($meal->save()) {
          return ['result'=>'success','meal'=>$meal,'error'=>''];
      }
      else {
          return ['result'=>'failed','meal'=>'','error'=>'unable to save changes'];
      }
    }

    public function modifyLaundryItem(Request $request) {
        $params = [];
        if (empty($request->new_name) == false && $request->new_name != 'undefined') {
            $params['new_name'] = 'string|min:2';
        }
        if (empty($request->new_price) == false && $request->new_price != 'undefined') {
            $params['new_price'] = 'numeric';
        }
        $params['item_id'] = 'required|numeric' ;
        $validator = Validator::make($request->all(),$params);
      if ($validator->fails())  {
        return ['result'=>'failed','item'=>'','error'=>$validator->errors()];
      }
      $item = Laundryitem::find($request->item_id);
      if ($item == null) {
          return ['result'=>'failed','item'=>'','error'=>'item id is unavailable'];
      }
      if ($request->new_name != null && $request->new_name != 'undefined') {
          $item->Name = $request->new_name;
      }
      if ($request->new_price != null && $request->new_price != 'undefined') {
          $item->Price = $request->new_price;
      }
      if ($item->save()) {
          return ['result'=>'success','item'=>$item,'error'=>''];
      }
      else {
          return ['result'=>'failed','item'=>'','error'=>'unable to save changes'];
      }
    }
}
