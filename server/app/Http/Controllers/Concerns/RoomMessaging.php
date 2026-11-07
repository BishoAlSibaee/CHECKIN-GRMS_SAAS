<?php

namespace App\Http\Controllers\Concerns;

use App\Jobs\RoomCheckin;
use App\Jobs\RoomMessage;
use App\Jobs\SendGuestOtp;
use App\Jobs\SendGuestSms;
use App\Facades\Firebase;
use App\Services\FcmService;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Projectsvariable;

trait RoomMessaging
{
  // the Firebase tokens of the rooms already asked in this request
  private $roomTokens = [];

    public function getRoomToken(Room $room) {
      if (!isset($this->roomTokens[$room->id])) {
        $this->roomTokens[$room->id] = Firebase::get($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'/token.json');
      }
      return $this->roomTokens[$room->id] ;
    }

    public function getRoomMessage(Room $room , Booking $b) {
      // the same text is kept in the database, so Firebase does not need to be asked
      $message = $room->WelcomeMessage;
      if ($message === null || $message === '') {
        $message = (string) Firebase::get($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'/WelcomeMessage.json');
      }
      return str_replace(" *G "," ".$b->ClientFirstName." ".$b->ClientLastName." ",$message);
    }

    public function sendMessageToRoom(Room $room ,Booking $b,String $title) {
      RoomMessage::dispatch($room->id, $b->id, $title)->afterCommit();
      return true;
    }

    public function sendRoomMessage(Room $room ,String $title,String $message) {
      $FcmToken = $this->getRoomToken($room);
      $resp = app(FcmService::class)->send($FcmToken, ['message' => $message, 'title' => $title]);
        $arrRoom = [
        'ClientMessage'=> $message,
      ];
      $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $resp ;
    }

    public function sendWebNotification(String $token ,String $message,String $title){
        $message = str_replace('"', "", $message);
        $resp = app(FcmService::class)->send($token, ['message' => $message, 'title' => $title]);
        return $resp['success'] == 1;
    }

    public function sendOrderToRoom(String $token ,String $order,int $roomNumber) {
        $order = str_replace('"', "", $order);
        return app(FcmService::class)->send($token, ['room' => $roomNumber, 'title' => $order]);
    }

    public function checkinRoom(Room $room ,Booking $b) {
      RoomCheckin::dispatch($room->id)->afterCommit();
      return true;
    }

    public function sendCheckinOrder(String $token ,String $roomNumber){
        $resp = app(FcmService::class)->send($token, ['title' => 'checkin', 'room' => $roomNumber]);
        return $resp['success'] == 1;
    }

    function setRoomMessage(Room $room,string $message) {
        $arrRoom = [
          'message'=> $message,
        ];
          $response = Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
    }

    function sendConfermationSMSToClient(Room $room,Booking $reservation, $randomNumber) {
        SendGuestSms::dispatch((string) $reservation->MobileNumber, (string) $randomNumber)->afterCommit();
        return ['queued' => true];
    }

    function isGuestApp() {
        $variables = Projectsvariable::all()->first();
        if ($variables == null) {
            return false;
        }
        if ($variables->GuestApp == 1) {
            return true;
        }
        return false;
    }

    function sendFBMessage($title,$message,$receipt) {
        return app(FcmService::class)->send($receipt, [], ['title' => $title, 'body' => $message]);
    }

    function sendWhatsupOTP($otp,$phone)
    {
        SendGuestOtp::dispatch((string) $otp, (string) $phone)->afterCommit();
        return ['queued' => true];
    }

    function sendSMSToClient($mobile, $randomNumber)
    {
        SendGuestSms::dispatch((string) $mobile, (string) $randomNumber)->afterCommit();
        return ['queued' => true];
    }
}
