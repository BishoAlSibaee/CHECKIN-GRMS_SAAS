<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use App\Models\Facilityuser;
use App\Models\Room;
use App\Models\Serverdevice;
use App\Models\Serviceemployee;
use App\Services\TokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * A route that needs a login token. Used as  token:staff  /  token:staff,Admin,Reception  /  token:device
 *
 * The apps send the token in the field my_token (or api_token) or as "Authorization: Bearer".
 *
 * What happens to a request without a good token depends on config('tokens.modes.<kind>'):
 *   off      nothing is checked
 *   monitor  the request goes through, and the refusal that would have been is written to
 *            storage/logs/token-audit*.log, to find out which callers do not send a token yet
 *   enforce  the request is refused (401: no good token, 403: a token that may not do this)
 */
class RequireToken
{
    public function handle(Request $request, Closure $next, string $kind, ...$departments)
    {
        // token:room|device  lets in a caller with a token of any of the kinds (the mode is the one of the first)
        $kinds = explode('|', $kind);
        $kind = $kinds[0];
        $mode = config('tokens.modes.'.$kind, 'monitor');
        if ($mode === 'off') {
          return $next($request);
        }

        [$status, $reason] = [401, 'missing'];
        foreach ($kinds as $one) {
          [$s, $r] = $this->check($request, $one, $departments);
          if ($s === 200) {
            [$status, $reason] = [200, ''];
            break;
          }
          if ($s === 403 || $status === 401 && $reason === 'missing') {
            [$status, $reason] = [$s, $r];
          }
        }
        if ($status === 200) {
          return $next($request);
        }

        Log::channel('token_audit')->warning('token '.$kind.' '.$reason, [
          'mode' => $mode,
          'route' => $request->path(),
          'ip' => $request->ip(),
          'hotel' => optional(\App\Support\Tenant::hotel())->slug,
          'room_id' => $request->input('room_id'),
          'device_id' => $request->input('device_id'),
        ]);

        if ($mode === 'enforce') {
          // a caller that keeps sending wrong tokens is slowed down, whatever it sends as the token
          $key = 'token-failures:'.$request->ip();
          $max = (int) config('tokens.limits.failures_per_minute');
          if (RateLimiter::tooManyAttempts($key, $max)) {
            return response()->json(['result' => 'failed', 'error' => 'too many refused requests, try again later'], 429)
              ->header('Retry-After', RateLimiter::availableIn($key));
          }
          RateLimiter::hit($key, 60);
          return response()->json([
            'result' => 'failed',
            'error' => $status === 401 ? 'a valid token is required' : 'this token is not allowed to do this',
          ], $status);
        }
        return $next($request);
    }

    // [200, ''] when the token is good, otherwise [401 or 403, why]
    private function check(Request $request, string $kind, array $departments): array
    {
        $plain = $request->bearerToken() ?: ($request->input('my_token') ?: $request->input('api_token'));
        if ($plain === null || trim((string) $plain) === '') {
          return [401, 'missing'];
        }
        $tokens = app(TokenService::class);

        if ($kind === 'staff') {
          $token = $tokens->find($plain, ['staff']);
          if ($token === null || !($token->tokenable instanceof Serviceemployee)) {
            return [401, 'invalid'];
          }
          $employee = $token->tokenable;
          // "upcoming" is a word for guests (a reservation that waits for its day), not a department
          $departments = array_values(array_diff($departments, ['upcoming']));
          if (count($departments) > 0 && !in_array($employee->department, $departments)) {
            return [403, 'department '.$employee->department];
          }
          // what the controller can use: who is asking, and with which token (to log that device out for example)
          $request->attributes->set('staff', $employee);
          $request->attributes->set('access_token', $token);
          return [200, ''];
        }

        if ($kind === 'device') {
          $token = $tokens->find($plain, ['device']);
          if ($token === null || !($token->tokenable instanceof Serverdevice)) {
            return [401, 'invalid'];
          }
          $device = $token->tokenable;
          // a control device works on its own record and on its own rooms only
          if ($request->filled('device_id') && (int) $request->input('device_id') !== (int) $device->id) {
            return [403, 'another device'];
          }
          if ($request->filled('room_id') && !$device->allowsRoom((int) $request->input('room_id'))) {
            return [403, 'room not allowed'];
          }
          if ($request->filled('room_number')) {
            $id = Room::where('RoomNumber', (int) $request->input('room_number'))->value('id');
            if ($id !== null && !$device->allowsRoom((int) $id)) {
              return [403, 'room not allowed'];
            }
          }
          $request->attributes->set('device', $device);
          return [200, ''];
        }

        if ($kind === 'room') {
          $token = $tokens->find($plain, ['room']);
          if ($token === null || !($token->tokenable instanceof Room)) {
            return [401, 'invalid'];
          }
          $room = $token->tokenable;
          // a tablet works on its own room only
          if ($request->filled('room_id') && (int) $request->input('room_id') !== (int) $room->id) {
            return [403, 'another room'];
          }
          if ($request->filled('room_number') && (int) $request->input('room_number') !== (int) $room->RoomNumber) {
            return [403, 'another room'];
          }
          foreach (['reservation_id', 'booking_id'] as $field) {
            if ($request->filled($field) && (int) $request->input($field) !== (int) $room->ReservationNumber) {
              return [403, 'another reservation'];
            }
          }
          $request->attributes->set('room', $room);
          return [200, ''];
        }

        if ($kind === 'facility') {
          $token = $tokens->find($plain, ['facility']);
          if ($token === null || !($token->tokenable instanceof Facilityuser)) {
            return [401, 'invalid'];
          }
          $user = $token->tokenable;
          // a user of a restaurant, coffee shop... works on that facility only
          if ($request->filled('facility_id') && (int) $request->input('facility_id') !== (int) $user->facility_id) {
            return [403, 'another facility'];
          }
          $request->attributes->set('facility_user', $user);
          $request->attributes->set('access_token', $token);
          return [200, ''];
        }

        if ($kind === 'guest') {
          $token = $tokens->find($plain, ['guest']);
          if ($token === null || !($token->tokenable instanceof Booking)) {
            return [401, 'invalid'];
          }
          $booking = $token->tokenable;
          // the stay is over (checked out, or its end has come): the token is no good any more
          if ($booking->isUpcoming()) {
            // a stay that has not started: only the routes that name "upcoming" (token:guest,upcoming) answer
            if (!in_array('upcoming', $departments, true)) {
              return [403, 'stay not started'];
            }
          } elseif (!$booking->isActive()) {
            return [401, 'stay ended'];
          }
          // a guest works on his own reservation, his own rooms and the locks of his rooms only
          foreach (['reservation_id', 'booking_id'] as $field) {
            if ($request->filled($field) && (int) $request->input($field) !== (int) $booking->id) {
              return [403, 'another reservation'];
            }
          }
          if ($request->filled('client_id') && (int) $request->input('client_id') !== (int) $booking->ClientId) {
            return [403, 'another client'];
          }
          if ($request->filled('room_id') && !$booking->allowsRoom((int) $request->input('room_id'))) {
            return [403, 'room not allowed'];
          }
          if ($request->filled('room_number') && !$booking->allowsRoomNumber((int) $request->input('room_number'))) {
            return [403, 'room not allowed'];
          }
          if ($request->filled('device_id') && !$booking->allowsLock((string) $request->input('device_id'))) {
            return [403, 'lock not allowed'];
          }
          $request->attributes->set('booking', $booking);
          return [200, ''];
        }

        return [401, 'unknown kind '.$kind];
    }
}
