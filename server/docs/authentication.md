# Login and tokens

The apps log in and get a token (Laravel Sanctum). They send it back in the field `my_token`
(the field they always used) or as `Authorization: Bearer <token>`. Old apps do not change.

## Staff

| | |
|---|---|
| Log in | `POST /api/users/login` with `job_number`, `password` (and `department` for the service app). Answer: `my_token`. At most 20 tries a minute. |
| Token | looks like `12\|Xk3...` (40 characters after the bar), stored **hashed** in `personal_access_tokens`, one per device. |
| Lifetime | `TOKEN_STAFF_HOURS` (12). Every use renews it. A token that is not used for that long ends. |
| Devices | `TOKEN_MAX_PER_USER` (5) devices at the same time, a sixth login ends the oldest one. Use 1 to allow one device only. |
| Hotel | a token only works in the hotel it was made in. |
| Log out | `POST /api/users/logout` (this device), `POST /api/users/logoutAll` (all devices). |
| Password | a new password (`updatePassword`) logs every other device out. |
| Delete | `deleteUser` deletes the employee and ends all his tokens. |

## Which routes need a token: the route files decide

A route asks for a login token with a middleware in `routes/*.php`, never inside the controller:

```php
Route::post('/addRoomReservation', [Reservations::class, 'addRoomReservation'])->middleware('token:staff');
Route::post('/addUser', [Users::class, 'addUser'])->middleware('token:staff,Admin,Reception');
Route::post('/addCleanupOrderControlDevice1', [Reservations::class, 'addCleanupOrderControlDevice1'])->middleware('token:device');
```

* `token:staff` any staff member of the hotel, `token:staff,Admin,Reception` only those departments, `token:device` a control device.
* The token comes in `Authorization: Bearer <token>` (preferred), or in the field `my_token` / `api_token` (older apps).
* Refused: **401** `{"result":"failed","error":"a valid token is required"}` (no token, a wrong one, one that ended, one of
  another hotel or another kind) and **403** (a good token that may not do this: another department, another device, another room).
* In the controller, `$request->attributes->get('staff')` is the employee who asked, `get('access_token')` the token he used.
* `tests/Feature/RouteProtectionTest.php` goes through every route. It fails when a route is open and is not in
  `tests/ledgers/open-routes.php` (a new route has to be protected or listed on purpose), and when a controller checks the token itself.
* The staff routes are always enforced. The other kinds (`device`, later `room`, `guest`) have the modes monitor / enforce, below.

## The first administrator of a hotel

The apps can not create the first employee. On the server:

```
php artisan hotel:admin <hotel> --name="..." --job-number=9001 --mobile=05... 
```

(the password is asked, it is not shown). He then adds the other employees from the app.

## Room tablets and control devices: pairing once, then they renew their own tokens

Nobody types a long token into a device, and nothing stops silently after a year.

1. **The enrollment secret of the hotel.** `hotel:create` shows it once (20 random characters, only a hash is kept in
   `hotels.enrollment_hash`). The installers know it. `php artisan hotel:enrollment <hotel>` makes a new one (devices that are
   paired already keep working). Keep it out of the apps' code: it is typed by the installer when a device is added.
2. **Pairing, once per device.** `POST /api/roomsManagement/pairRoom` (`room_id`, `enrollment_secret`) or `pairControlDevice`
   (`device_id`, `enrollment_secret`) answers with `token`, `refresh_token`, `expires_at`, `refresh_expires_at` (also `device_token`
   = `token` for a device). The device keeps both. A wrong secret: 403. A room / device that is paired already: **409**, so a leaked
   secret can not take over a device that works: reception first frees it with `unpairRoom` / `unpairControlDevice` (Admin or Reception).
3. **Working.** The device sends `token` in every request (`my_token`, or `Authorization: Bearer`). It lives `TOKEN_ROOM_ACCESS_DAYS` /
   `TOKEN_DEVICE_ACCESS_DAYS` days (7).
4. **Renewing, with nobody.** Before `token` ends (or on the first 401) the device calls `refreshRoomToken` (`room_id`) or
   `refreshControlDeviceToken` (`device_id`) with the `refresh_token` (Bearer, `refresh_token` or `my_token`) and gets a new pair; the
   old `token` stops at once. A refresh token lives `TOKEN_ROOM_REFRESH_DAYS` / `TOKEN_DEVICE_REFRESH_DAYS` days (180) and every
   renewal makes a fresh one, so a device that reaches the server once in 180 days never needs anybody.
5. **If the answer is lost** the same refresh token still works for `refresh_grace_minutes` (10). **After that, using it again means it
   was copied:** every token of the device is ended, it is marked as not paired, a line goes to `token_audit`, and reception pairs it again.
6. By hand: `php artisan room:token <hotel> <room id or number>`, `php artisan device:token <hotel> <device id or name>` and the routes
   `issueRoomToken`, `resetControlDeviceToken` (Admin or Reception) give a device a new pair directly. They are for a device that can not
   pair itself; the old tokens stop working.

The pairing and renewing routes are open on purpose (throttled): they are in the `public` list of `tests/ledgers/open-routes.php`.
A room's token is valid for its room only (`room_id` is compared), a device's for its own record and its own rooms.
Routes with `token:room`: `loginRoom`, `logoutRoom`, `modifyRoomFirebaseToken`, `addSOSOrder`, `addRoomServiceOrderRoomDevice`; with `token:room|device`
(a tablet or a controller): `setClientInOrOut`, `setDoorOpenOrClosed`, `setPowerOnOrOff`, `setRoomOnlineOrOffline`.

Routes with `token:device`: the 31 `...ControlDevice1..5` routes, `modifyServerDeviceFirebaseToken`, `modifyServerDeviceFirebaseStatus`,
`getRoomsForControllDevice`, `getServerDeviceById`. Routes with `token:staff,Admin,Reception`: `addControlDevice` (answers with the pair as well),
`deleteControlDevice`, `getServerDevices`. A device can only work on the rooms of its list (`roomsIds`, or all) and can only change its own
record (`device_id`), so nobody can put a phone in place of the controller.

## The guest app: mobile + code, a token for the stay

* **Login.** `POST /api/reservations/login` (`mobile`, `password` = the 6 digit code of the SMS sent when the room was booked). The answer has `token`,
  `ends_at`, the `reservation` (without the hash of the code), the `rooms` and the `suite`. The guest can log in from the day the stay starts.
  The links with the reservation number (`guestLogin`, `/guest/car?number=`) are gone: the number alone opens nothing.
* **Wrong codes.** After `tokens.guest_login_attempts` (5) wrong codes in a row for the same mobile the login answers 429 for
  `guest_login_lock_minutes` (15), even with the right code. A mobile that does not exist gets the same 401 as a wrong code. A right code clears the count.
  `login` is also limited to 20 requests a minute per IP.
* **The token lasts as long as the stay.** It is checked against the reservation on every request (`RequireToken`, kind `guest`): it stops when the guest
  checks out or when the end (end date + the checkout time of the hotel, in the time zone of the hotel) has passed, and **when reception extends the stay
  the same token works again** - nothing to renew, nothing to send. `TOKEN_GUEST_MAX_DAYS` (90) is only the longest a token row can exist.
* **A guest works on his own reservation only:** `reservation_id` / `booking_id` must be his (403 otherwise), `client_id` his client, `room_id` one of his rooms, and
  `device_id` the lock (`rooms.LockName`) of one of his rooms. Used by `checkReservationValidity` (`token:guest`) and the door routes `getTuyaToken`,
  `getTuyaTicket`, `unlockWithoutPassword`, `addClientDoorOpen`, `addClientDoorOpenAndOpen`, `addClientDoorOpenRecord`, `addClientParkingOpenRecord`
  (`token:staff|guest`: a staff token or a guest token). `token:a|b` lets in a token of any of the kinds.
* **Lost code.** `POST /api/reservations/resendGuestCode` (`mobile`) makes a new code for the active reservation of that mobile and sends it by the SMS of the hotel (the
  old code stops working). The answer is always the same, and it is answered at most 3 times an hour per mobile.
* **Firebase.** `POST /api/reservations/guestFirebaseToken` (guest token) answers a custom token for Firebase with the claims `kind` = `guest`, `hotel`, `rooms` (the numbers of his
  rooms, a suite number too) and `until` (an hour from now, in ms). The app signs in with it and asks again before the hour is over (`SessionService`): a guest who has checked out
  or whose stay ended gets no new token. The rules (`deploy/firebase.rules.json`) let him read and write the service fields of his own rooms (`Cleanup`, `Laundry`, `DND`, `Checkout`,
  `RoomService`, `RoomServiceText`, `SOS`, `ClientMessage`), read the rest he shows (`Buttons`, `Restaurant`, `roomStatus`, `temp`), read and write the commands of his own `Devices/<room>`, and read
  `DevicesData/<room>` of his rooms and `DevicesData/Elevator*` / `Parking*`; nothing else, and nothing after `until`. A guest can control the room for at most an hour after he checks out.
* **Doors and barriers.** The guest app does not sign the requests of the lock service: it sends its token and the lock id, the server signs with the account of the hotel (`TuyaService`).
  A guest may use the locks of his rooms and the barriers of the parking of the hotel (the ids are read from `DevicesData/Parking*` of the database, kept 5 minutes).
* **Orders of his room.** `addRoomServiceOrderRoomDevice` and `cancelServiceOrderControlDevice1` take `token:room|device|guest` (the guest for his own `room_id`).
* **Rating.** `POST /api/reservations/rateStay` (`rating` 1 to 5, guest token) saves the rating of the stay in `bookings.Rating` (he can change it while the stay is on).
  `GET /api/reservations/getAverageRating?start_date=&end_date=` (staff) answers the average and the number of the rated stays that ended in the period.
* `TOKEN_MODE_GUEST` is `monitor` at first, like the other kinds: switch to `enforce` when the guest app sends the token. (`token:room|guest` routes follow the mode of `room`.)

## The facility app (restaurant, coffee shop, laundry...)

* **Login.** `POST /api/facilitys/loginFacilityUser` (`facility_id`, `user`, `password`): the user is looked for **in that facility** (two facilities may
  have a user with the same name), 20 requests a minute per IP. The answer has `my_token` (same text in `mytoken`), a token of kind `facility`
  that lives `TOKEN_STAFF_HOURS` hours and is renewed while it is used. A new password (`changeFacilityUserPassword`, `resetFacilityUserPassword`) ends all its tokens.
* **The user works on his facility only:** a `facility_id` of another facility is refused (403), and so is an order (`order_id`) of another facility.
  `getRestOrders`, `getRestOrder`, `getRestOrderItems`, `finishRestOrder` take `token:facility|staff,Admin,Reception`: the staff of the facility, or
  Admin / Reception of the hotel (all facilities). `setFacilityUserToken` sets the push token of **the user of the token** (the `user` field is not used any more).
* **Menus and orders of the rooms** (`get...MenuesForRoom`, `get...MenueMealsForRoom`, `getLaundryItemsRoomDevice`, `addRestaurantOrder`) take `token:room|guest|facility`:
  the tablet of a room, a guest, or a user of a facility (a waiter adds an order for a room). A room or a guest can order only for his own `room_id`.
* `addParking` is Admin / Reception; `getParkings` takes any token (staff, facility, room, guest). `getfacilitys` and `getfacilitytypes` stay open on purpose: the app shows
  the list to choose the facility before it logs in. `resetFacilityUserPassword` is Admin / Reception.
* `TOKEN_MODE_FACILITY` is `monitor` at first: switch to `enforce` when the facility app sends the token.

## The reads (what every app asks)

Every read needs a token now. Kinds are listed in `token:a|b|c` (a token of any of them is let in); a room, a guest or a device is also checked against the thing it names.

| Routes | Who |
|---|---|
| `getbuildings`, `getfloors`, `getBuildingFloors`, `getRoomTypes`, `getProjectVariables`, the elevator reads (`getElevators`, `getElevatorsForApp`, `getElevatorFloors`, `getElevatorPermissionByElevatorId`), `hmacSha265` | any kind: staff, device, room, guest, facility |
| `getRooms`, `getSuites`, `getFloorRooms`, `getFloorSuites`, `getBuildingRooms` (every room of the hotel) | staff and control devices only |
| `getRoomByNumber`, `getReservationRooms`, `getRoomReservation`, `getSuiteReservation` | staff, device, room, guest - a room asks for its own `room_number` and the reservation it holds now, a guest for his own rooms and reservation (403 otherwise) |

* `getProjectVariables` never sends the password of the project or the Tuya secret (hidden in the model); a room never sends its push token (`rooms.token` is hidden in the model); a reservation never sends the hash of its code.
* `settings` of a hotel are the row of `projectsvariables`, tied to the hotel by the column `Hotel` (foreign key to `hotels.id`, unique: one row per hotel).
* A room tablet or a guest app that used `getRooms` for the whole hotel has to use the data it got at login (`rooms`, `suite`) or `getRoomByNumber`.

## Limits of requests (429)

Every device of a hotel reaches the server from the same public address, so a limit per address would stop a whole hotel. The limit `throttle:api` (all routes) is therefore:

* a caller **with a token** is counted by its token: `API_LIMIT_PER_TOKEN` (600 a minute). A control device may send twenty orders in the same second;
  another device of the same hotel is not slowed down by it.
* a caller **without a token** is counted by its address: `API_LIMIT_PER_ADDRESS` (120 a minute).
* **refused requests** (no good token) are also counted per address: from `API_LIMIT_FAILURES` (60 a minute) on the answer is 429 with `Retry-After`. A made-up token does not
  start a new count, and a good token is not affected.
* the logins and pairing routes keep their own, lower limits (`throttle:20,1`, `throttle:10,1`).

A device that gets 429 (or 5xx) should send the same request again after a second, with a longer wait each time: the orders do not repeat themselves.

## Moving a group of routes to "token required" without breaking anything

A route with `token:<kind>` follows `TOKEN_MODE_<KIND>` in `.env` (`TOKEN_MODE_DEVICE`, `TOKEN_MODE_ROOM`; `TOKEN_MODE_STAFF` is `enforce`):

| mode | a request without a good token |
|---|---|
| `off` | nothing is checked |
| `monitor` (default) | goes through, and is written to `storage/logs/token-audit-*.log` with the route, the IP, the hotel |
| `enforce` | refused: 401 (no good token) or 403 (a token that may not do this) |

1. Leave `monitor`. Pair every device (or give it a pair by hand with `device:token` / `room:token`) and update its program to send the token.
2. Read `storage/logs/token-audit-*.log`: every line is a caller that would be refused. Wait until the callers you know are gone from it.
3. Set `TOKEN_MODE_DEVICE=enforce` (and `TOKEN_MODE_ROOM=enforce`) (then `php artisan config:cache`). To go back, set `monitor`.

## Other kinds of users

* `loginProject` gives a token with the ability `project`. Nothing checks it yet.

## Maintenance

* `php artisan tokens:prune` removes the tokens that ended. It runs every day (`app/Console/Kernel.php`),
  the server needs the usual cron line for `schedule:run`.
* A token is made with `App\Services\TokenService::issue()`, never with `createToken()` directly,
  so that it gets its hotel and its end date.
