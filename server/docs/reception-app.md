# The reception app (D:\CheckinBooking\GRMS Front, Angular 15)

What the app does with the server, what was changed to fit the backend and what is left.

## Checked
* The 97 API calls of the app exist on the server with the same verbs (checked by reading the code, route by route).
* Login: `users/login` (`job_number`, `password`) answers `my_token`; the app keeps it in memory (`AppComponent.MyToken`) and still sends it as the field `my_token`, which the server accepts.

## Done
* `src/app/api.interceptor.ts`: every request to the server carries `Authorization: Bearer` and `X-Hotel`; 401 sends the user back to the login with a message, 403 and 429 are explained once (8 tests).
* `src/assets/config.json` read before the application starts (`src/app/app-config.ts`): the address of the server, the name of the hotel, the Firebase node. One build for every hotel.
* The link of the guest with the reservation number (`guestSmsUrl`) is gone from the app (the server does not have that address any more; the guest app logs in with mobile + code).

* **Firebase (done, 2026-10-15).** The app uses the Firebase project of the installation (`environment.ts`, `environment.prod.ts`, `firebase-messaging-sw.js` have its web settings: the same for every hotel).
  After the login on the server `SessionService` asks `users/firebaseToken` and signs in to Firebase with the custom token (the login screen waits for it and says so if it fails).
  The paths follow the layout of firebase.md: `<hotel>/Rooms/B1/F1/R101` (suites `.../S<number>`), `<hotel>/Devices`, `/DevicesData`, `/Moods`, `/MoodsManagement`, `/CardIssuers`, `/ServerDevices`, `/ServiceUsers`
  (84 lines changed by one script, then checked). When the page closes the login ends on the server and in Firebase (`users/logout`, `signOut`).
* The rules in `deploy/firebase.rules.json` are published on the Firebase project and were tested for real (`ALL GOOD`): sign in with the token of the server, read the own hotel, refuse another hotel, refuse
  what is not in the rules, write only what a department may. The whole chain (real PHP server, real database) was run too.

## Decided with the owner (2026-10-15)
* The two writes to the third Firebase project (`hotelservices-ebe66`: mini bar copy, `Facilities` copy) are removed.
* The push to the devices when a user is deleted (`removeUserFromUserDevice`, with the old FCM server key) is removed, and the key text was removed from the commented code in `main-page.component.ts`.
  The key itself must still be revoked in the old Firebase project (it stays in the git history of the app).
* The browser push (VAPID key): not needed, a new notification system will be made.
* `.env` lost `FIREBASE_SERVER_KEY` and `FIREBASE_CREDENTIALS_FILE_LEGACY`, and the service account file of the old project was deleted from `storage/app/json` (`php artisan firebase:check` still passes).

* Cleaning of the working folder of the server: the duplicate Firebase key file in the root, `app (1).zip`, `vendor_old` and a video file were deleted (the key still lives in `storage/app/json`).
* **The mini bar is removed from the app** (the three screens, the button on the main page, its part of the check out, the routes): its six legacy pages are gone. The server still has the tables and models of the mini bar and the field `MiniBarCheck` of a room (not touched).

## The old PHP pages (done, 2026-10-15)
The app no longer calls the old PHP system of the hotel (`AppComponent.URL` is gone from every live call). What was found:
* 22 of the 52 places were fields nobody used (leftovers of an earlier migration): removed.
* The searches of orders by building, floor and for the whole hotel looped over the rooms and called one old page for each room (and used property names of the old system, `BuildingId`, `buildingId`, `FloorId`, that the
  new data does not have, so they could not work). They now make **one** request each to new routes: `getServiceOrdersByAll` / `getFacilityOrdersByAll`, narrowed by `building_id`, `floor_id`, `room_id`, `order_type`, with
  `status` 0, 1 or 2 (both); `getServiceOrdersByBuilding/Floor` and `getFacilityOrdersByBuilding/Floor` exist too (`OrdersSearchService` in the app, `OrdersOfManyRoomsTest` on the server).
* Room types: `addRoomType` and `modifyRoomType` are new routes (`RoomTypesTest`); `deleteroomtype` answers POST as well as DELETE; the confirmation dialog no longer calls an address by itself unless it is given one.
* Remove a user by job number uses `users/deleteUser` (it ends the logins of that user and removes it from Firebase too).
* Dead code removed: the screen "all meals" (no way led to it), `getHotels` of the login, the old suite reservation method, the browser push methods of `MessagingService` (a new notification system will come).
  A bug on the way: `if (res.result = "success")` in the suite reservation (an assignment, so it was always true).
* The maintenance orders and the photos (the other system at `ratco-solutions.com/RatcoManagementSystem`) were removed from the app on request: three screens, the button, their classes and the `ratcoProjectId` setting.
* Kept on purpose: the rating dialog (`getAverageRatingByTheRooms.php`, it will be turned on again with the guest app), `bait-elmoneh.online` in `get-orders.service.ts` (commented code).

## Tested in a real browser (2026-10-15)
Headless Chrome (puppeteer-core, in the session folder, not in the project) drove the built app against a PHP server on a demo database (`grms_demo`, hotel `demo`, administrator 9001) and the real Firebase project:
* login on the server and sign-in to Firebase with the custom token, main page with the 12 rooms, floors, counters;
* every screen opened without a console error or a refused request (26 screens, 60+ API calls);
* room types: add, add again (refused with the right message), rename, delete;
* searches of orders by building, by floor and for the whole hotel (3 orders of room 101 each);
* all users, remove a user (and a job number that does not exist), check out of a room with the guest's data (the room becomes "needs preparing", `roomStatus` 3).
Found by the test: nothing broken in the migrated screens. The demo hotel was filled through the API (building, 12 rooms, room types, a restaurant with a menu and a meal, a client). Remarks: `addfacility` needs the photo as an uploaded file; the facility user is created with the facility name as user name and password (change it).

## Left
1. **Ratings.** The dialog still calls the old page. It needs a route where the guest sends the rating and a route that gives the average by room (the column `bookings.Rating` exists and is always 0).
2. Commands that the app writes straight to Firebase (locks, power, shutters, curtains, AC): move to the API routes one by one if wanted, the rules allow them now for reception and administrators only.
3. The screens that were not clicked in the test: booking a room, extending a stay, the restaurant / coffee shop / laundry managers with data, the control devices, the project settings, the cards.

## Reservations for a later day (2026-10-21)
* The check-in date of the booking dialog (`book-room`) is a date field; a date after today saves an **upcoming** reservation (nothing happens in the room; the guest gets his code). Suites: today only.
* Menu **Reservations**: **Upcoming reservations** (`upcoming-reservations` component: list, *Activate now*, *Cancel*, the note of an activation that failed) and **Guests rating** (opens `rating-dialog`, which now uses `getAverageRating`).
* Server side: see `grms-changes-for-pms.md`.
