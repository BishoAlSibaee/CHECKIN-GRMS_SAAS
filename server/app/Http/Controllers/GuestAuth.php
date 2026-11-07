<?php

namespace App\Http\Controllers;

use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Client;
use App\Models\Suite;
use App\Models\Booking;
use App\Models\Room;
use App\Services\GoogleServiceAccount;

use App\Http\Controllers\Concerns\RoomMessaging;

class GuestAuth extends Controller
{
  use RoomMessaging;

    // The guest logs in with the mobile number and the code he got by SMS when the room was booked.
    // After a few wrong codes in a row for the same mobile the login is locked for a while.
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'mobile' => 'required|numeric',
            'password' => 'required|numeric',
        ]);

        if ($validator->fails())  {
            return response(['result'=>'failed','login'=>'','error'=>$validator->errors()],422);
        }

        $key = 'guest-login:'.Tenant::id().':'.$request->mobile;
        $lock = (int) config('tokens.guest_login_lock_minutes');
        if (Cache::has($key.':locked')) {
          return response(['result'=>'failed','login'=>'','error'=>'too many wrong codes, try again later'],429);
        }

        $reservation = null;
        $client = Client::where('Mobile' , '=' , $request->mobile)->first();
        if ($client) {
          $bookings = Booking::where('ClientId', '=' , $client->id)->whereIn('Status', [Booking::ACTIVE, Booking::UPCOMING])->orderByDesc('id')->get();
          foreach ($bookings as $booking) {
            // a stay that is on, or one that is waiting for its day (the guest sees the data of his reservation and nothing to control yet)
            if (($booking->isUpcoming() || ($booking->hasStarted() && $booking->isActive())) && password_verify($request->password,$booking->password)) {
              $reservation = $booking;
              break;
            }
          }
        }

        if ($reservation === null) {
          // the same answer whether the mobile is known or not
          $failures = (int) Cache::get($key, 0) + 1;
          Cache::put($key, $failures, now()->addMinutes($lock));
          if ($failures >= (int) config('tokens.guest_login_attempts')) {
            Cache::put($key.':locked', true, now()->addMinutes($lock));
            Cache::forget($key);
            Log::channel('token_audit')->warning('guest login locked', ['mobile'=>$request->mobile,'ip'=>$request->ip(),'hotel'=>Tenant::hotel()->slug]);
          }
          return response(['result'=>'failed','login'=>'','error'=>'the mobile number or the code is wrong, or there is no active reservation'],401);
        }

        Cache::forget($key);
        $suite = null;
        $upcoming = $reservation->isUpcoming();
        $rooms = $upcoming ? $reservation->intendedRooms() : Room::where('ReservationNumber',$reservation->id)->get();
        if ($reservation->RoomOrSuite == 2)
        {
            $suite = Suite::where('SuiteNumber','=',$reservation->RoomNumber)->first();
        }
        $token = app(TokenService::class)->issueGuestToken($reservation);
        return response(['result'=>'success', 'code' => 1,'token'=>$token,'ends_at'=>$reservation->endsAt()->toIso8601String(),'stage'=>$upcoming ? 'upcoming' : 'active','activates_at'=>$reservation->activatesAt()->toIso8601String(),'reservation'=>$reservation, 'rooms' => $rooms , 'suite' => $suite],200);
    }

    // A guest who lost the code asks for a new one: it goes by SMS to the number of the active reservation. The answer is
    // the same whether the mobile is known or not, and it can be asked a few times an hour only.
    public function resendGuestCode(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'mobile' => 'required|numeric',
        ]);
        if ($validator->fails())  {
            return response(['result'=>'failed','error'=>$validator->errors()],422);
        }

        $key = 'guest-resend:'.Tenant::id().':'.$request->mobile;
        $done = ['result'=>'success','error'=>'','message'=>'if there is an active reservation for this mobile, a new code was sent'];
        if (Cache::get($key, 0) >= 3) {
          return response($done,200);
        }
        Cache::put($key, Cache::get($key, 0) + 1, now()->addHour());

        $client = Client::where('Mobile' , '=' , $request->mobile)->first();
        $booking = $client ? Booking::where('ClientId', $client->id)->whereIn('Status', [Booking::ACTIVE, Booking::UPCOMING])->orderByDesc('id')->first() : null;
        if ($booking && ($booking->isActive() || $booking->isUpcoming())) {
          $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
          $booking->password = password_hash($code, PASSWORD_DEFAULT);
          $booking->save();
          $this->sendSMSToClient((string) ($booking->MobileNumber ?: $request->mobile), $code);
        }
        return response($done,200);
    }

    // The guest app signs in to Firebase with this token (the guest reads and commands his own rooms there, see deploy/firebase.rules.json).
    // It carries the numbers of his rooms and the time it stops being good: Firebase renews its own keys for ever, so the app asks again
    // before that time, and a guest who has checked out (or whose stay ended) gets nothing.
    public function firebaseToken(Request $request)
    {
        $booking = $request->attributes->get('booking');
        if ($booking === null) {
          return response(['result'=>'failed','error'=>'a valid token is required'],401);
        }
        $hotel = Tenant::hotel();
        $numbers = Room::where('ReservationNumber', $booking->id)->pluck('RoomNumber');
        $rooms = [];
        if ((int) $booking->RoomOrSuite === 2) {
          // the whole suite was booked: his rooms (above) and the suite itself, which has its own devices (Devices/Suite301) and its node S301. The number of the suite is not
          // the number of a room: a room that has the same number is not his.
          $rooms = ['Suite'.$booking->RoomNumber => true, 'S'.$booking->RoomNumber => true];
        }
        else {
          $numbers = $numbers->push($booking->RoomNumber);
        }
        $numbers = $numbers->unique();
        // the rules can not cut a name, so each room is listed as the names of its nodes: 101 (Devices), R101 and S101 (Rooms). Firebase allows 1000 bytes of claims.
        foreach ($numbers as $number) {
          $names = [(string) $number => true, 'R'.$number => true, 'S'.$number => true];
          if (strlen(json_encode($rooms + $names)) > 700) {
            break;
          }
          $rooms += $names;
        }
        $seconds = 3600;
        $token = app(GoogleServiceAccount::class)->customToken(
          'guest-'.$hotel->id.'-'.$booking->id,
          ['kind' => 'guest', 'hotel' => $hotel->firebase_prefix, 'rooms' => $rooms, 'until' => (time() + $seconds) * 1000],
          $seconds
        );
        if ($token === null) {
          return response(['result'=>'failed','error'=>'the database service is not set up on the server'],503);
        }
        return ['result'=>'success','token'=>$token,'expires_in'=>$seconds,'hotel'=>$hotel->firebase_prefix,'error'=>''];
    }

    // The guest rates his stay (1 to 5); he can change it while the stay is on.
    public function rateStay(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'rating' => 'required|numeric|min:1|max:5',
        ]);
        if ($validator->fails())  {
            return response(['result'=>'failed','error'=>$validator->errors()],422);
        }
        $booking = $request->attributes->get('booking');
        if ($booking === null) {
          return response(['result'=>'failed','error'=>'a valid token is required'],401);
        }
        $booking->Rating = round((float) $request->rating * 2) / 2;
        $booking->save();
        return ['result'=>'success','rating'=>(float) $booking->Rating,'error'=>''];
    }

    // The average of the ratings of the stays that ended in a period (staff).
    public function getAverageRating(Request $request)
    {
        $validator = Validator::make($request->all(),[
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
        if ($validator->fails())  {
            return response(['result'=>'failed','error'=>$validator->errors()],422);
        }
        $query = Booking::where('Rating', '>', 0)->whereBetween('EndDate', [$request->start_date, $request->end_date]);
        return ['result'=>'success','average'=>round((float) $query->avg('Rating'), 2),'count'=>$query->count(),'error'=>''];
    }
}
