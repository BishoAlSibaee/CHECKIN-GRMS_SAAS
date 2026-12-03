<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Room;
use App\Models\Projectsvariable;

use App\Http\Controllers\Concerns\HotelSettingsStore;
use App\Http\Controllers\Concerns\ReservationSupport;
use App\Http\Controllers\Concerns\RoomStateInFirebase;

class HotelSettings extends Controller
{
  use HotelSettingsStore, ReservationSupport, RoomStateInFirebase;

    public function getLogo() {
        $project = Projectsvariable::all()->first();
        if ($project != null) {
            // the name and the logo only (nothing private): the login screen of the guest shows them before there is a token
            return ['result' => 'success','logo'=>$project->Logo,'name'=>$project->projectName,'error'=>''] ;
        }
        return ['result' => 'failed','logo'=>'','error'=>'no project variables detected'] ;
    }

    public function setTemperatureSetPoint(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_temp' => 'required|numeric',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','temperatur'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectHasTermostate() == false) {
        return ['result' => 'failed' , 'temperatur' => '' , 'error' => 'no thermostate descovered in your project'];
      }
      $temp = $request->input('new_temp');
      if ($temp < 16) {
        return ['result'=>'failed','temperatur'=>$temp,'error'=>'temperature '.$temp.' is very low'];
      }
      if ($temp > 30) {
        return ['result'=>'failed','temperatur'=>$temp,'error'=>'temperature '.$temp.' is very high'];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','interval'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->Temp = $temp ;
      if ($projestVariable->save()) {
        $this->setTemperature($temp);
        $this->setTemperatureSetPointInFirebase($temp);
        return ['result'=>'success','newTemp'=>$temp,'error'=>''];
      }
      else {
        return ['result'=>'failed','temperatur'=>$temp,'error'=>'unable to set temperature in project variables '];
      }
    }

    public function setACSenarioActive(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectHasTermostate() == false) {
        return ['result' => 'failed' , 'newStatus' => '' , 'error' => 'no thermostate descovered in your project'];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->ACSenarioActive = $status ;
      if ($projestVariable->save()) {
          $this->setACSenarioActiveInFirebase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set ac active'];
      }
    }

    // the power scenario of the control device: on or off for the whole hotel
    public function setPowerScenarioActive(Request $request) {
      return $this->setPowerScenarioSwitch($request, 'PowerScenarioActive');
    }

    // the power scenario works in the booked rooms only (1) or in every room (0)
    public function setPowerScenarioBookedOnly(Request $request) {
      return $this->setPowerScenarioSwitch($request, 'PowerScenarioBookedOnly');
    }

    private function setPowerScenarioSwitch(Request $request, string $column) {
      $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->$column = $status;
      if ($projestVariable->save()) {
        $this->setPowerScenarioInFirebase($column, $status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to save the power scenario setting'];
    }

    public function setClientInPowerOff(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->PoweroffClientIn = $status ;
      if ($projestVariable->save()) {
          $this->setClientInPowerOffInFirebase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set ac active'];
      }
    }

    public function setPoweroffAfterHK(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->PoweroffAfterHK = $status ;
      if ($projestVariable->save()) {
          $this->setsetPoweroffAfterHKInFirebase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set ac active'];
      }
    }

    public function setClientBackActions(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_actions' => 'required|string',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newActions'=>'','error'=>$validator->errors()];
      }
      $actions = $request->new_actions;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newActions'=>'','error'=>'your project variables not registered'];
      }
      $projestVariable->OnClientBack = $actions ;
      if ($projestVariable->save()) {
          $this->setClientBackActionsInFirebase($actions);
        return ['result'=>'success','newActions'=>$actions,'error'=>''];
      }
      else {
        return ['result'=>'failed','newActions'=>'','error'=>'unable to set ac active'];
      }
    }

    public function setHKPrepareTime(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_time' => 'required|string',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newTime'=>'','error'=>$validator->errors()];
      }
      $time = $request->new_time;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newTime'=>'','error'=>'your project variables not registered'];
      }
      $projestVariable->HKCleanupTime = $time ;
      if ($projestVariable->save()) {
          $this->setHKPrepareTimeInFirebase($time);
        return ['result'=>'success','newTime'=>$time,'error'=>''];
      }
      else {
        return ['result'=>'failed','newTime'=>'','error'=>'unable to set ac active'];
      }
    }

    public function setCheckinModeActive(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->CheckinModeActive = $status ;
      if ($projestVariable->save()) {
          $this->setCheckinModeActiveInFirebase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set ac active'];
      }
    }

    public function setCheckinModeActions(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_actions' => 'required|string',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newActions'=>'','error'=>$validator->errors()];
      }
      $actions = $request->new_actions;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newActions'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->CheckinActions = $actions ;
      if ($projestVariable->save()) {
          $this->setCheckinModeActionInFirebase($actions);
        return ['result'=>'success','newActions'=>$actions,'error'=>''];
      }
      else {
        return ['result'=>'failed','newActions'=>$actions,'error'=>'unable to set ac active'];
      }
    }

    public function setCheckoutModeActive(Request $request) {
        $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->CheckoutModeActive = $status ;
      if ($projestVariable->save()) {
          $this->setCheckoutModeActiveInFirebase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set ac active'];
      }
    }

    public function setCheckoutModeActions(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_actions' => 'required|string',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newActions'=>'','error'=>$validator->errors()];
      }
      $actions = $request->new_actions;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newActions'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->CheckoutActions = $actions ;
      if ($projestVariable->save()) {
          $this->setCheckoutModeActionInFirebase($actions);
        return ['result'=>'success','newActions'=>$actions,'error'=>''];
      }
      else {
        return ['result'=>'failed','newActions'=>$actions,'error'=>'unable to set ac active'];
      }
    }

    public function setSetpointInterval(Request $request) {
      $validator = Validator::make($request->all(),[
        'setpoint_interval' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','interval'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectHasTermostate() == false) {
        return ['result' => 'failed' , 'interval' => '' , 'error' => 'no thermostate descovered in your project'];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','interval'=>'','error'=>'your project variables not registered'];
      }
      $interval = $request->input('setpoint_interval');
      if ($interval == 0) {
        return ['result'=>'failed','interval'=>'','error'=>'setpoint interval could not be 0'];
      }
    //   if ($interval < 5) {
    //     return ['result'=>'failed','interval'=>'','error'=>'setpoint interval could not be less than 5'];
    //   }
      $projestVariable->Interval = $interval;
      if ($projestVariable->save()) {
          $this->setTempIntervalInDBs($interval);
          $this->setSetPointIntervalInFirebase($interval);
          return ['result' => 'success' , 'interval' => $interval ,'error'=>''];
      }
      else {
        return ['result'=>'failed','interval'=>'','error'=>'could not modify interval in project variables'];
      }
    }

    public function setDoorsWarningInterval(Request $request) {
      $validator = Validator::make($request->all(),[
        'door_interval' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','interval'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectHasDoorSensor() == false) {
        return ['result' => 'failed' , 'interval' => 0 , 'error' => 'no doorsensor descovered in your project'];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','interval'=>0,'error'=>'your project variables not registered'];
      }
      $interval = $request->input('door_interval');
      if ($interval == 0) {
        return ['result'=>'failed','interval'=>0,'error'=>'door interval could not be 0'];
      }
    //   if ($interval < 5) {
    //     return ['result'=>'failed','interval'=>0,'error'=>'door interval could not be less than 5'];
    //   }
      $projestVariable->DoorWarning = $interval;
      if ($projestVariable->save()) {
          $this->setDoorInterval($interval);
          $this->setDoorsWarningIntervalInFirebase($interval);
          return ['result' => 'success' , 'interval' => $interval ,'error'=>''];
      }
      else {
        return ['result'=>'failed','interval'=>'','error'=>'could not modify interval in project variables'];
      }
    }

    public function setWelcomeMessage(Request $request) {
      $validator = Validator::make($request->all(),[
        'message' => 'required',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','message'=>'','error'=>$validator->errors()];
      }
      if ($this->checkIfProjectRoomsHasControlScreens() == false) {
        return ['result' => 'failed' , 'message' => 0 , 'error' => 'no room control screen descovered in your project'];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','message'=>0,'error'=>'your project variables not registered'];
      }
      $message = $request->input('message');
      $projestVariable->WelcomeMessage = $message;
      if ($projestVariable->save()) {
          $this->setWelcomeMessageInDBs($message);
          $this->setWelcomeMessageInFirebase($message);
          return ['result' => 'success' , 'message' => $message ,'error'=>''];
      }
      else {
        return ['result'=>'failed','message'=>'','error'=>'could not modify message in project variables'];
      }
    }

    public function setCheckinModeDuration(Request $request) {
      $validator = Validator::make($request->all(),[
        'duration' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','duration'=>'','error'=>$validator->errors()];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','duration'=>'','error'=>'your project variables not registered'];
      }
      $duration = $request->input('duration');
    //   if ($duration < 5) {
    //     return ['result'=>'failed','duration'=>'','error'=>'duration should not be less than 5'];
    //   }
      $projestVariable->CheckInModeTime = $duration;
      if ($projestVariable->save()) {
          $this->setCheckinModeDurationInDBs($duration);
          $this->setCheckinModeDurationInFirebase($duration);
          return ['result' => 'success' , 'duration' => $duration , 'error' => ''];
      }
      else {
        return ['result'=>'failed','duration'=>'','error'=>'could not modify duration in project variables'];
      }
    }

    public function setCheckoutModeDuration(Request $request) {
      $validator = Validator::make($request->all(),[
        'duration' => 'required|numeric',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','duration'=>'','error'=>$validator->errors()];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','duration'=>'','error'=>'your project variables not registered'];
      }
      $duration = $request->input('duration');
    //   if ($duration < 5) {
    //     return ['result'=>'failed','duration'=>'','error'=>'duration should not be less than 5'];
    //   }
      $projestVariable->CheckOutModeTime = $duration;
      if ($projestVariable->save()) {
          $this->setCheckoutModeDurationInDBs($duration);
          $this->setCheckoutModeDurationInFirebase($duration);
          return ['result' => 'success' , 'duration' => $duration , 'error' => ''];
      }
      else {
        return ['result'=>'failed','duration'=>'','error'=>'could not modify duration in project variables'];
      }
    }

    public function setLogo(Request $request) {
      $validator = Validator::make($request->all(),[
        'image' => 'required|image|mimes:jpg,png,jpeg,gif,svg|max:2048',
      ]);
      if ($validator->fails())  {
        return ['result'=>'failed','logo'=>'','error'=>$validator->errors()];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','logo'=>'','error'=>'your project variables not registered'];
      }
      $image_path = $request->file('image')->store('images','public');
      $projestVariable->Logo = $this->URL.$image_path;
      if ($projestVariable->save()) {
          $this->setLogoInDBs($projestVariable->Logo);
          return ['result' => 'success' , 'logo' => $image_path , 'error' => ''];
      }
      else {
        return ['result'=>'failed','logo'=>'','error'=>'could not modify logo in project variables'];
      }
    }

    public function setGuestAppActive(Request $request) {
        $validator = Validator::make($request->all(),[
        'new_status' => 'required|boolean',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $status = $request->new_status;
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->GuestApp = $status ;
      if ($projestVariable->save()) {
          $this->setGuestAppActiveInFireBase($status);
        return ['result'=>'success','newStatus'=>$status,'error'=>''];
      }
      else {
        return ['result'=>'failed','newStatus'=>$status,'error'=>'unable to set guestapp active'];
      }
    }

    public function setCheckoutTime(Request $request) {
        $validator = Validator::make($request->all(),[
        'new_time' => 'required|string',
      ]);
      if ($validator->fails())  {
          return ['result'=>'failed','newStatus'=>'','error'=>$validator->errors()];
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','newStatus'=>0,'error'=>'your project variables not registered'];
      }
      $projestVariable->CheckoutTime = $request->new_time ;
      if ($projestVariable->save()) {
          $this->setCheckoutTimeInFireBase($request->new_time);
        return ['result'=>'success','variables'=>$projestVariable,'error'=>''];
      }
      else {
        return ['result'=>'failed','variables'=>'','error'=>'unable to set guestapp active'];
      }
    }

    // the time of the day a reservation that was made for a later day becomes active
    public function setCheckinTime(Request $request) {
      $validator = Validator::make($request->all(),[
        'new_time' => ['required','regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
      ]);
      if ($validator->fails())  {
        return response(['result'=>'failed','variables'=>'','error'=>$validator->errors()],422);
      }
      $projestVariable = Projectsvariable::all()->first();
      if ($projestVariable == null) {
        return ['result'=>'failed','variables'=>'','error'=>'your project variables not registered'];
      }
      $projestVariable->CheckinTime = strlen($request->new_time) == 5 ? $request->new_time.':00' : $request->new_time ;
      $projestVariable->save();
      return ['result'=>'success','variables'=>$projestVariable,'error'=>''];
    }
}
