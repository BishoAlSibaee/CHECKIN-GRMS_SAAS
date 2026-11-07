<?php

namespace App\Http\Controllers;

use Exception;
use App\Services\TokenService;
use Illuminate\Http\Request;
use App\Models\Facility;
use App\Models\Facilityuser;
use App\Support\Tenant;
use Validator;

class FacilityUsers extends Controller
{
    public function loginFacilityUser(Request $request) {
        $validator = Validator::make($request->all(),[
          'facility_id' => 'required|numeric',
          'user' => 'required',
          'password' => 'required'
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $facility = Facility::find($request->facility_id);
        if ($facility == null) { 
          return ['result'=>'failed','error'=>'no such facility'];
        }
        $user = Facilityuser::where('facility_id',$facility->id)->where('UserName',$request->user)->first();
        if ($user == null) {
            return ['result'=>'failed','error'=>'no such user'];
        }
        if ($user->UserName == $request->user && $user->checkPassword($request->password)) {
            $myToken = app(TokenService::class)->issue($user, 'app', ['facility'], config('tokens.staff_hours'));
            return ['result'=>'success','user'=>$user,'my_token'=>$myToken,'mytoken'=>$myToken,'error'=>''];
        }
        else {
          return ['result'=>'failed','error'=>'invailed password'];
        }
    }

    public function changeFacilityUserPassword(Request $request) {
        $validator = Validator::make($request->all(),[
          'facility_id' => 'required|numeric',
          'user' => 'required',
          'old_password' => 'required',
          'new_password' => 'required|min:6|different:old_password',
          'conf_password' => 'required|same:new_password'
        ]);
        if ($validator->fails()) {
          return ['result'=>'failed','update'=>null,'error'=>$validator->errors()];
        }
        $user = Facilityuser::where('facility_id',$request->facility_id)->where('UserName',$request->user)->first();
        if ($user == null) {
          return ['result'=>'failed','update'=>null,'error'=>'no such user'];
        }
        if (!$user->checkPassword($request->old_password)) {
          return ['result'=>'failed','update'=>null,'error'=>'old password is incorrect'];
        }
        try {
          $user->Password = $request->new_password;
          $user->save();
          $user->tokens()->delete();
          return ['result'=>'success','update'=>'updated successfully','error'=>''];
        }
        catch(\Exception $e) {
          return ['result'=>'failed','update'=>null,'error'=>$e->getMessage()];
        }
    }

    // used by the administration to give a facility user a new password without knowing the old one
    public function resetFacilityUserPassword(Request $request) {
        $validator = Validator::make($request->all(),[
          'facility_id' => 'required|numeric',
          'user' => 'required',
          'new_password' => 'required|min:6',
        ]);
        if ($validator->fails()) {
          return ['result'=>'failed','update'=>null,'error'=>$validator->errors()];
        }
        $user = Facilityuser::where('facility_id',$request->facility_id)->where('UserName',$request->user)->first();
        if ($user == null) {
          return ['result'=>'failed','update'=>null,'error'=>'no such user'];
        }
        try {
          $user->Password = $request->new_password;
          $user->save();
          $user->tokens()->delete();
          return ['result'=>'success','update'=>'password reset successfully','error'=>''];
        }
        catch(\Exception $e) {
          return ['result'=>'failed','update'=>null,'error'=>$e->getMessage()];
        }
    }

    // the push token (FCM) of the user who is logged in
    public function setFacilityUserToken(Request $request) {
        $validator = Validator::make($request->all(),[
          'token' => 'required'
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $user = $request->attributes->get('facility_user');
        $user->token = $request->token ;
        try{
            $user->save();
            return ['result'=>'success'];
        }catch(Exception $e){
            return ['result'=>'failed','error'=>$e->getMessage()];
        }
    }

    // The Firebase token of a user of a facility (restaurant, coffee shop): it may only read the rooms of the hotel (orders come to the rooms), nothing else.
    public function firebaseToken(Request $request) {
      $user = $request->attributes->get('facility_user');
      $hotel = Tenant::hotel();
      $token = app(\App\Services\GoogleServiceAccount::class)->customToken(
        'facility-'.$hotel->id.'-'.$user->id,
        ['kind' => 'staff', 'hotel' => $hotel->firebase_prefix, 'dept' => 'Facility']
      );
      if ($token === null) {
        return response(['result'=>'failed','error'=>'the database service is not set up on the server'],503);
      }
      return ['result'=>'success','token'=>$token,'expires_in'=>3600,'hotel'=>$hotel->firebase_prefix,'error'=>''];
    }
}
