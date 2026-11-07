<?php

namespace App\Http\Controllers\Concerns;

use App\Facades\Firebase;
use Illuminate\Http\Request;
use App\Models\Facility;
use App\Models\Room;
use App\Models\Restaurantorder;
use App\Models\Facilityuser;
use App\Jobs\SendPush;
use Illuminate\Support\Facades\Log;

trait FacilityOrderSupport
{
    // a user of a facility sees and closes the orders of his facility only (the staff of the hotel see all)
    private function orderOfAnotherFacility(Request $request, Restaurantorder $order): bool
    {
        $user = $request->attributes->get('facility_user');
        return $user !== null && (int) $order->Facility !== (int) $user->facility_id;
    }

    // The staff of the facility learn about a new order: the flags of the room (the app of the restaurant listens to them) and a push to its users.
    // The apps can not write these flags any more (the rules of the database), the server does.
    public function announceRestaurantOrder(Room $room, Facility $facility, Restaurantorder $order) {
      try {
        Firebase::retry(3,100)->patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json', [
          'Restaurant' => (int) $order->dateTime,
          'Facility' => (int) $facility->id,
        ]);
        foreach (Facilityuser::where('facility_id', $facility->id)->get() as $user) {
          $token = trim((string) $user->token);
          if ($token === '' || $token === '0') {
            continue;
          }
          SendPush::dispatch($token, [], ['title' => $room->RoomNumber.' '.$facility->Name, 'body' => 'New order from room '.$room->RoomNumber]);
        }
      } catch (\Throwable $e) {
        Log::error('The staff of facility '.$facility->id.' could not be told about order '.$order->id.': '.$e->getMessage());
      }
    }

    public function finishRestInFirebase(Room $room) {
      $arrRoom = [
        'dep'=> $this->setDepRoom($room),
        'Restaurant'=> 0,
        'Facility'=> 0,
      ];
      $response = Firebase::patch($this->firebaseUrl.'/'.$this->projectName.'/Rooms/B'.$room->Building.'/F'.$room->Floor.'/R'.$room->RoomNumber.'.json',$arrRoom);
      return $response->successful();
    }

    public function setDepRoom(Room $room) {
        $orders = array();
        array_push($orders,$room->Cleanup);
        array_push($orders,$room->Laundry);
        array_push($orders,$room->RoomService);
        array_push($orders,$room->DND);
        array_push($orders,$room->SOS);
        array_push($orders,$room->Restaurant);
        array_push($orders,$room->Checkout);
        sort($orders);
        $biggest = $orders[(count($orders)-1)];
        $result = '';
        switch ($biggest) {
            case 0 :
            $result = '0';
            break;
          case $room->Cleanup :
            $result = 'Cleanup';
            break;
          case $room->Laundry :
            $result = 'Laundry';
            break;
          case $room->RoomService :
            $result = 'RoomService';
            break;
          case $room->DND :
            $result = 'DND';
            break;
          case $room->SOS :
            $result = 'SOS';
            break;
          case $room->Restaurant :
            $result = 'Restaurant';
            break;
          case $room->Checkout :
            $result = 'Checkout';
            break;
          
          default:
            $result = '0';
            break;
        }
        return $result;
    }
}
