<?php

namespace App\Http\Controllers;

use Exception;
use App\Facades\Firebase;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Validator;
use App\Models\Serviceemployee;
use App\Models\Projectsvariable;
use App\Models\Room;
use Illuminate\Support\Facades\Http;

class Users extends Controller
{
    //

    // add
    public function login(Request $request) {
        $validator = Validator::make($request->all(),[
          'job_number' => 'required',
          'password' => 'required',
          'department' => 'max:40|in:Service,Cleanup,Laundry,RoomService,Restaurant,Reception,Installer'
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
          return $result ;
        }
        if ($request->input('department') == null || $request->input('department') == "") {
            $employee = Serviceemployee::where('jobNumber',$request->input('job_number'))->first();
            if ($employee == null) { 
              return ['result'=>'failed','user'=>null,'error'=>'no such user'];
            }
            else if ($employee->department != "Admin" && $employee->department != "Reception") { 
                return ['result'=>'failed','user'=>null,'error'=>'not allowed to login to Reception'];
            }
        }
        else {
            $employee = Serviceemployee::where('jobNumber',$request->input('job_number'))->where('department',$request->input('department'))->first();
            if ($employee == null) { 
              return ['result'=>'failed','user'=>null,'error'=>'no such user'];
            }
            else if ($employee->department == "Admin" || $employee->department == "Reception") { 
                return ['result'=>'failed','user'=>null,'error'=>'not allowed to login to Service app'];
            }
        }
        
        if (password_verify($request->input('password'),$employee->password)) {
          $employee->logedin = 1 ;
          if($employee->save()) {
            // one token for each device the employee logs in on
            $myToken = app(TokenService::class)->issue($employee, $request->input('device_name', 'app'), ['staff', 'department:'.$employee->department], config('tokens.staff_hours'));
            $this->setLogedinUserInFirebase($employee,1);
            return ['result'=>'success','my_token'=>$myToken,'user'=>$employee,'error'=>''];
          }
          else {
            return ['result'=>'failed','user'=>'','error'=>'unable to verify user'];
          }
        }
        else {
          return ['result'=>'failed','user'=>'','error'=>'invailed password'];
        }
    }
    
    public function loginProject(Request $request) {
        $validator = Validator::make($request->all(),[
          'project_name' => 'required',
          'password' => 'required',
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','project'=>'','error'=>$validator->errors()];
          return $result ;
        }
        $project = Projectsvariable::where('projectName',$request->project_name)->get()->first();
        if ($project == null) { 
          return ['result'=>'failed','project'=>'','error'=>'no such project'];
        }
        if (password_verify($request->input('password'),$project->projectPassword)) {
            $myToken = app(TokenService::class)->issue($project, 'project', ['project'], config('tokens.staff_hours'));
            return ['result'=>'success','token'=>$myToken,'error'=>''];
        }
        else {
          return ['result'=>'failed','project'=>'','error'=>'invailed password'];
        }
    }

    // add
    // Only a staff member of Admin or Reception can add an employee. The first administrator of a hotel
    // is made on the server with: php artisan hotel:admin
    public function addUser(Request $request) {
      $validator = Validator::make($request->all(),[
        'name' => 'required|max:100',
        'job_number' => 'required|tenant_unique:serviceemployees,jobNumber|numeric|digits_between:3,10',
        'password' => 'required',
        'department' => 'required|max:40',
        'mobile' => 'required',
      ]);
      if ($validator->fails()) {
        $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
        return $result ;
      }
      $serviceemployee = new Serviceemployee();
      $serviceemployee->projectId = Tenant::id();
      $serviceemployee->name = $request->input('name');
      $serviceemployee->jobNumber = $request->input('job_number');
      $serviceemployee->password = password_hash($request->input('password'), PASSWORD_DEFAULT);
      $serviceemployee->department = $request->input('department');
      $serviceemployee->mobile = $request->input('mobile');
      $serviceemployee->token = '';
      $serviceemployee->control = 'all';
      $serviceemployee->logedin = 1;
      try{
        $serviceemployee->save();
        $this->addUserToFIrebase($serviceemployee);
        return ['result'=>'success','user'=>$serviceemployee->jobNumber.' '.$serviceemployee->name,'error'=>''];
      }
      catch(\Exception $e){
        return ['result'=>'failed','insertedRow'=>'','error'=>'unable to add user to db '.$e->getMessage()];
      }
    }
    
    public function checkUser(Request $request) {
        $validator = Validator::make($request->all(),[
           'user_id'=>'required|numeric',
           ]);
      if ($validator->fails())  {
        return ['result'=>'failed','user'=>'','error'=>$validator->errors()];
      }
      $user = Serviceemployee::find($request->user_id);
      if ($user == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '. $request->user_id .' is unavailable'];
      }
      return $user->logedin;
    }
    
    public function modifyUserFirebaseToken(Request $request) {
        $validator = validator::make($request->all(),[
        'id' => 'required|numeric',
        'token' => 'required'
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $user = Serviceemployee::find($request->id);
      if ($user == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '. $request->id .' is unavailable'];
      }
      if (!$this->mayActFor($request, $user)) {
          return response(['result'=>'failed','error'=>'not allowed for another employee'],403);
      }
      $user->token = $request->token ;
      try{
          $user->save();
          // the pushes of the orders are sent to the phones that are listed in the ServiceUsers node (the app can not write there any more)
          Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json',['token' => $user->token]);
          return ['result'=>'success','token'=>$user->token,'error'=>''];
      }catch(Exception $e){
          return ['result'=>'failed','token'=>'','error'=>$e->getMessage()];
      }
    }
    
    // add
    public function modifyUser(Request $request) {
        $params = [];
        if (empty($request->name) == false && $request->name != 'undefined') {
            $params['name'] = 'max:10';
        }
        if (empty($request->job_number) == false && $request->job_number != 'undefined') {
            $params['job_number'] = 'tenant_unique:serviceemployees,jobNumber|numeric|digits_between:3,10';
        }
        if (empty($request->department) == false && $request->department != 'undefined') {
            $params['department'] = 'max:40';
        }
        $params['id']='required';
       $validator = Validator::make($request->all(),$params);
      if ($validator->fails())  {
        return ['result'=>'failed','user'=>''.$request->job_number,'error'=>$validator->errors()];
      }
      $User = Serviceemployee::find($request->id);
      if ($User == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '.$request->id.' is unavailable'];
      }
      if ($request->name != null && $request->name != 'undefined') {
          $User->name = $request->name;
      }
      if ($request->job_number != null && $request->job_number != 'undefined') {
          $User->jobNumber = $request->job_number;
      }
      if ($request->department != null && $request->department != 'undefined') {
          $User->department = $request->department;
      }
      if ($request->mobile != null && $request->mobile != 'undefined') {
          $User->mobile = $request->mobile;
      }
      if ($User->save()) {
          $this->modifyUserInFirebase($User);
          return ['result'=>'success','user'=>$User,'error'=>''];
      }
      else {
          return ['result'=>'failed','user'=>'','error'=>'unable to modify user'];
      }
    }
    
    
    // add
    public function modifyUserControl(Request $request) {
       $validator = Validator::make($request->all(),[
           'user_id'=>'required|numeric',
           'new_rooms'=>'required',
           ]);
      if ($validator->fails())  {
        return ['result'=>'failed','user'=>'','error'=>$validator->errors()];
      }
      $User = Serviceemployee::find($request->user_id);
      if ($User == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '. $request->user_id .' is unavailable'];
      }
      $User->control = $request->new_rooms;
      if ($User->save()) {
          $this->modifyUserControlInFirebase($User);
          return ['result'=>'success','user'=>$User,'error'=>''];
      }
      else {
          return ['result'=>'failed','user'=>'','error'=>'unable to modify user'];
      }
    }

    // add
    public function deleteUser(Request $request) {
      $validator = Validator::make($request->all(),[
        'job_number' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','user'=>'','error'=>$validator->errors()];
      }
      $jobNumber = $request->input('job_number');
      $user = Serviceemployee::where('jobNumber',$jobNumber)->first();
      if ($user == null) {
        return ['result'=>'failed','user'=>'','error'=>'no users has '.$jobNumber.' jobnumber'];
      }
      app(TokenService::class)->revokeAll($user);
      if ($user->delete()) {
        $response = Firebase::delete($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json');
        return ['result'=>'success','user'=>'user deleted','error'=>''];
      }
      return ['result'=>'failed','user'=>'','error'=>'unable to delete user in db'];
    }

    // add
    public function updatePassword(Request $request) {
      $validator = Validator::make($request->all(),[
        'job_number' => 'required|numeric',
        'old_password' => 'required',
        'new_password' => 'required',
        'conf_password' => 'required',
      ]);
      if ($validator->fails())  {
        $result = ['result'=>'failed','update'=>null,'error'=>$validator->errors()];
        return $result ;
      }
        $employee = Serviceemployee::where('jobNumber',$request->input('job_number'))->first();
        if ($employee == null) {
          return ['result'=>'failed','update'=>null,'error'=>'job number is un available'];
        }
        else {
          if (password_verify($request->input('old_password'),$employee->password)) {
            if ($request->input('new_password') == $request->input('conf_password')) {
              $pass = password_hash($request->input('new_password'), PASSWORD_DEFAULT);
              $employee->password = $pass ;
              $employee->save();
              // the other devices of the employee are logged out, this one stays
              app(TokenService::class)->revokeAll($employee, $request->attributes->get('access_token')->id);
              return ['result'=>'success','updated'=>'updated successfully','error'=>''];
            }
            else {
              return ['result'=>'failed','update'=>'','error'=>'new password and confermation password are incompatible'];
            }
          }
          else {
            return ['result'=>'failed','update'=>'','error'=>'old password is incorrect'];
          }
        }
    }

    // The Firebase custom token of the employee who is logged in. The app signs in to Firebase with it, and the rules of the database
    // let it read and write only what belongs to the hotel and the department in the token (deploy/firebase.rules.json).
    public function firebaseToken(Request $request) {
      $employee = $request->attributes->get('staff');
      $hotel = Tenant::hotel();
      $token = app(\App\Services\GoogleServiceAccount::class)->customToken(
        'staff-'.$hotel->id.'-'.$employee->id,
        ['kind' => 'staff', 'hotel' => $hotel->firebase_prefix, 'dept' => (string) $employee->department, 'job' => (string) $employee->jobNumber]
      );
      if ($token === null) {
        return response(['result'=>'failed','error'=>'the database service is not set up on the server'],503);
      }
      return ['result'=>'success','token'=>$token,'expires_in'=>3600,'hotel'=>$hotel->firebase_prefix,'error'=>''];
    }

    // log out of this device
    public function logout(Request $request) {
      $employee = $request->attributes->get('staff');
      $request->attributes->get('access_token')->delete();
      if ($employee->tokens()->count() == 0) {
        $employee->logedin = 0;
        $employee->save();
        $this->setLogedinUserInFirebase($employee,0);
      }
      return ['result'=>'success','error'=>''];
    }
    // log out of every device
    public function logoutAll(Request $request) {
      $employee = $request->attributes->get('staff');
      app(TokenService::class)->revokeAll($employee);
      $employee->logedin = 0;
      $employee->save();
      $this->setLogedinUserInFirebase($employee,0);
      return ['result'=>'success','error'=>''];
    }

    function addUserToFIrebase(Serviceemployee $user) {
      $arrUser = $this->convertUserToArray($user);
      $response = Firebase::retry(3,100)->put($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json',$arrUser);
      return $response->successful();
    }

    function convertUserToArray(Serviceemployee $user) {
      $arrUser = [
        'id' => $user->id,
        'projectId' => $user->projectId,
        'name' => $user->name,
        'jobNumber' => $user->jobNumber,
        'department' => $user->department,
        'mobile' => $user->mobile,
        'token' => $user->token,
        'control' => $user->control,
        'logedin' => 0
      ];
      return $arrUser;
    }

    function modifyUserControlInFirebase(Serviceemployee $user) {
      $arrUser = ['control' => $user->control];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json',$arrUser);
      return $response->successful();
    }
    
    function modifyUserInFirebase(Serviceemployee $user) {
      $arrUser = ['name' => $user->name,'jobNumber'=>$user->jobNumber,'mobile'=>$user->mobile,'department'=>$user->department];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json',$arrUser);
      return $response->successful();
    }

    function setLogedinUserInFirebase(Serviceemployee $user,int $status) {
      if ($status == 0 || $status == 1) {
        $arrUser = ['logedin' => $user->logedin];
        $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/ServiceUsers/'.$user->jobNumber.'.json',$arrUser);
        return $response->successful();
      }
      return null ;
    }
    
    // an employee works on his own record; the administration and the reception may work on any
    private function mayActFor(Request $request, Serviceemployee $user) {
      $me = $request->attributes->get('staff');
      return $me !== null && ($me->id == $user->id || in_array($me->department, ['Admin', 'Reception'], true));
    }

    // add
    function getALlUsers(Request $request) {
        return Serviceemployee::where('logedin',1)->get();
    }
    
    // add
    function getUserById(Request $request) {
        $validator = Validator::make($request->all(),[
          'user_id' => 'required',
        ]);
        if ($validator->fails()) {
          $result = ['result'=>'failed','insertedRow'=>null,'error'=>$validator->errors()];
          return $result ;
        }
        return Serviceemployee::find($request->user_id);
    }
    
    // add
    function getUserRooms(Request $request) {
        $validator = validator::make($request->all(),[
        'id' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','error'=>$validator->errors()];
      }
      $user = Serviceemployee::find($request->id);
      if ($user == null) {
          return ['result'=>'failed','user'=>'','error'=>'user id '. $request->id .' is unavailable'];
      }
      if (!$this->mayActFor($request, $user)) {
          return response(['result'=>'failed','error'=>'not allowed for another employee'],403);
      }
      if ($user->control == "all") {
          return Room::all();
      }
      else {
          $roomsArr = explode("-",$user->control);
          $rrr = Room::all();
          $rooms = array();
          for ($i=0;$i<count($rrr);$i++) {
              for ($j=0;$j<count($roomsArr);$j++) {
                 if ($rrr[$i]->RoomNumber == $roomsArr[$j]) {
                  array_push($rooms,$rrr[$i]);
                  break;
                }
              }
          }
          return $rooms ;
      }
    }
}
