# The guest app (D:\CheckinBooking\GRMS Guest Front, Angular 18)

What the app does with the server, what was changed to fit the backend and what is left.

## Done (2026-10-19)
* `assets/config.json` (read before the application starts, `app-config.ts`): the address of the server, the name of the hotel on the server (`X-Hotel`), the node of the hotel in Firebase. One build for every hotel.
  The build is a page of the browser only (no server rendering): the settings come from that file.
* `api.interceptor.ts`: every request carries `Authorization: Bearer <token of the guest>` and `X-Hotel`; 401 ends the session and goes to the login, 403 and 429 are explained once.
* `session.service.ts`: the token of the stay is kept on the phone (`localStorage.GuestToken`), so an open page does not ask for the code again; after the login the app asks `reservations/guestFirebaseToken`, signs in to Firebase
  with it and renews it before the hour is over. The rooms are shown after the sign in.
* Login: no call before the login needs a token any more (the page used `getProjectVariables` before the login, which needs one). The logo of the hotel shows after the login.
* The paths in Firebase follow `docs/firebase.md`: `<hotel>/Rooms/B1/F1/R101` (suites `S101`), `<hotel>/Devices/<room>/...`, `<hotel>/DevicesData/...`. The Firebase project is the one of the installation (same as the reception app).
* Doors and barriers: `ZigbeeLock.ts` does not hold a secret and does not sign any more; it sends the token and the lock id, the server signs. **The old file had the client id and the client secret of the lock service in the code that
  was served to every guest: the owner should change that secret in the Tuya console.**
* The focus check of the stay (`guestLogin`, a route that does not exist any more) uses `checkReservationValidity`.
* A new hotel has no service buttons yet (`ServiceSwitchButtons` is empty): the app no longer breaks on that.
* **Rating** (new): a star button in the toolbar opens a dialog of 5 stars (`rateStay`); the reception app asks the average with `getAverageRating` (its rating dialog now uses it).
* Tested in a real browser against the demo hotel: login with mobile and code, the token kept and the page opened again, 14 calls without a refusal, rating saved.

## Firebase rules (published 2026-10-19)
The rules of the guest are published and tested live (`rules_live_test.php`: 17 checks for the guest, all good). In the browser the guest app reads its room without a refusal and writes `Cleanup` and `DND` of its own room.
Note: the rules language has no `substring`, so the token lists each room three times (`101`, `R101`, `S101`).

## Prices of the orders (done)
`addRestaurantOrder` reads the price of every item from the menu of the facility (restaurant or coffee shop items); the discount of an item is a percentage; the price, name and total sent by the app are ignored, an item of another facility or a quantity below 1 is refused (`OrderPricesTest`). The app shows the price after the discount.

## The refresh problem (2026-10-20)
Causes found and fixed:
1. `checkReservationValidity` compared dates with the clock of the server (12-hour `h`, the time zone of the server), not of the hotel: a guest who logs in after midnight of the hotel but before the server's date changes got a 400 on the refresh, and the app then erased the reservation number and asked for the login again. It now uses the same check as the token (`hasStarted` / `isActive`, time zone and checkout time of the hotel); test in `GuestAppBackendTest`.
2. The app erased `ReservationId` on any answer that was not a success: now only the end of the session (401, handled by the interceptor) sends the guest out; another refusal shows a message and keeps the login.
3. A refresh on the restaurant or cart screen (their data lives in memory) crashed the page: they go back to the room page.
4. The room that is selected for an order was set only after the guest touched a tab (`room_id` of undefined): the first room is selected from the start.
5. A change of `roomStatus` in Firebase sent the guest to the login by itself: the app asks the server first.
6. The toolbar showed the fixed name "RATCO" and a broken logo for a hotel without logo: the name of the hotel and the default logo are used.

## Left
1. The rest of the room control in the browser (lights, AC, curtains, lock, elevators, parking need devices in the demo hotel; only the service buttons were clicked).
3. `TOKEN_MODE_GUEST`, `TOKEN_MODE_ROOM` to `enforce` (together with the room tablet).
4. The guest app and the room tablet use the same code for the room; the pages for several rooms / suites were not clicked in the test (one room was).
