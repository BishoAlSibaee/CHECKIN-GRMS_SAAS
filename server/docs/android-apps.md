# Android apps

Folder: `D:\CheckinBooking\GRMS Controller - Room - HouseKeeping` (modules `housekeeping`, `controller`, `app` = the app that programs the smart devices).
All three use the package `com.ratco.checkin` and the Firebase project `checkingrms-1dd04` (`google-services.json` in each module).

## What the server gives the apps

| Need | Route | Who |
|---|---|---|
| Login of an employee | `users/login` -> `my_token` | staff |
| Login of a user of a restaurant | `facilitys/loginFacilityUser` -> `my_token` | facility |
| Firebase token of an employee | `users/firebaseToken` (claims `kind=staff`, `hotel`, `dept`, `job`) | staff |
| Firebase token of a facility user | `facilitys/firebaseToken` (claims `kind=staff`, `dept=Facility`: reads the rooms, nothing else) | facility |
| Firebase token of a control device | `roomsManagement/deviceFirebaseToken` (claims `kind=device`, `hotel`, `name`, `until`) | device |
| Smart home + lock account of the hotel | `roomsManagement/getSmartHomeAccount` | device, Admin, Installer, Service, Cleanup, Laundry, RoomService |
| Open a door | `roomsManagement/unlockRoomDoor` (the server signs; the employee must control the room) | device, staff |
| Push token of the phone | `users/modifyUserFirebaseToken` (own record only; Admin/Reception may do it for others) | staff |
| Rooms of an employee | `users/getUserRooms` (own rooms only; Admin/Reception for others) | staff |

Every request carries `Authorization: Bearer <my_token>` and, when the host does not tell the hotel, `X-Hotel`.
The accounts of the smart home are written by the operator in the admin dashboard (`POST /hotels/{id}/integrations`).

**Known trade-off:** the Tuya SDK logs in on the phone, so the account of the hotel reaches the phones of the service departments that switch the power of a room.
It is given only to a logged-in employee of those departments and every answer is written in the `token_audit` log. To remove it later the power commands must go through the server.

## Firebase layout used by the apps

`<hotel>/Rooms/B<building>/F<floor>/R<room>` (suites `S<number>`), `<hotel>/ServiceUsers/<job>/control` (an employee reads only his own, to learn that his rooms changed),
`Devices`, `DevicesData`, `Moods`, `MoodsManagement`, `ServerDevices/<name>`, `ProjectVariables`, `DevicesControls`, `Templates`. See `firebase.md` and `deploy/firebase.rules.json`.
An app never writes to `Rooms` (only reception does); what an app wants to change goes through the API and the server writes it.

## Housekeeping app (done, compiles)

* No list of projects: the login screen has a **Hotel Code** field (the `slug` of the hotel, shown in the admin dashboard) next to the job number and the password. It is kept in the phone and asked again only after 4 long presses on the logo (`Api/HotelConfig`). The server is the same for every hotel (`GRMS_SERVER` in `housekeeping/build.gradle`: check the address).
* `Api/GrmsRequest` adds the headers (only for the hotel server, never for another address); `Api/Session` signs in to Firebase with the custom token and loads the smart home account.
* The old push key, the Tuya client id/secret, `getProjects.php`, the unused `MainActivity2`, `ZigbeeLock` and `RequestSignUtils` are gone (copies of the removed files are in the session folder, not in the project).
* **Notifications (done, tested on a phone):** the server pushes a new order to the Service department (every order) and to the department of the order (`ServiceNotifier`); a cancelled order comes as data.
  The app has `Services/PushService` (shows both kinds, also with the app open), the channel `orders` (sound + vibration, `Api/Push`), the permission `POST_NOTIFICATIONS` (asked on the first start, Android 13+), and registers a new phone token itself (`onNewToken`).
  The push list is read from `<hotel>/ServiceUsers/<job>/token`: the server writes it when the phone registers (`modifyUserFirebaseToken`); a phone that logged out (token 0 or empty) is skipped.
* **Hardening (done, tested on a phone):** the login of the employee is kept encrypted (`Api/Secure`, Android Keystore; the old plain file is deleted, so employees log in once again), `allowBackup=false`, the screens after the login are not exported, the permissions the app never used are removed
  (reboot, kill processes, overlay, phone state, exact alarm), the log lines that printed a token are gone. One shared request queue (`MyApp.queue()`), 15 s timeout, a read is tried twice and a write once.
  A 401 from the server ends the session: the saved login is erased and the login screen opens with a message (`MyApp.sessionExpired`). A screen that opens without the login in memory (the system killed the app) sends the employee through the login screen, which logs him in again.
  Still open: the crash reports go to an outside address (`ErrorRegister`), release code is not shrunk (no `minify`), the passwords of `MyKey.jks` are in `build.gradle`.
* **Listeners (done, tested on a phone):** the main screen opens ONE listener for each room and kind of order (`watchFlag`, `Classes/RoomWatchers`): its first answer is the first reading, so the second reading of every room is gone
  (a Service employee: 6 listeners for a room instead of 11 readings + listeners; a Cleanup employee: 4 instead of 7). All of them are closed together when the rooms are loaded again and when the screen closes (before, the status and SOS listeners were never closed and added again every time).
  A room that does not answer no longer stops the first drawing of the list.
* **New look (done for the login, main, rooms and the dialogs; tested on a phone in dark, light and Arabic RTL):** design tokens `ds_*` from the Stitch design system (`values/ds_colors.xml`, dark values in `values-night/`), the theme `Base.Theme.Test` and the styles `Ds.*` (`values/themes.xml`). Every `Dialog(context)` is rounded through the theme (`Ds.Dialog`).
  The room status colors come from `Classes/RoomColors` (the color of the number block of an order card). The texts are in `strings.xml` with the Arabic in `values-ar/`.
  The menu of the employee (change password, log out) was never visible (the theme has no action bar): the account button of the main bar opens it. Still English: the title of the main screen and the messages written in the Java code; the restaurant screens are not redesigned yet.
* **A tap on an order opens its dialog** (room, kind, the text of a room service order, when it was asked and how long ago) with two buttons: *Finish order* (the same call as before, `reservations/finishServiceOrder`) and *Cancel* (closes the dialog). A long press does the same.
* **Language and colors:** the account menu (and two links under the login card) opens the choice of the language (follow the phone / English / Arabic) and the appearance (follow the phone / light / dark). They are kept by the app (`Api/UiPrefs`, `AppCompatDelegate`) and change at once.
* **Restaurant screens (redesigned, tested on a phone):** the orders of the facility (cards), the order (the room or suite, the date, the total, the reservation, its meals) and *Finish order*; the account button (language, appearance, log out).
  Two things were broken and are fixed: the server now sets the flags `Restaurant` / `Facility` of the room and pushes the users of the facility when an order is placed (`announceRestaurantOrder`; the apps can not write these flags any more), and a user of a facility may read `roomsManagement/getRooms` (the list of rooms the screen needs).
  The phone of a restaurant user registers its push token with `facilitys/setFacilityUserToken`. The listener of new orders was never opened (a user was compared with a text): fixed.
* **Project structure (2026-10-25):** `core` (library: login/session/push/language code, the design tokens, the dialogs, the strings in English and Arabic), `housekeeping` (staff of the departments: orders, rooms, Tuya), `restaurant` (users of a restaurant or a coffee shop: their orders; no Tuya, no Bluetooth) and the older `controller` and `app`.
  Each app extends `CoreApp` (`MyApp`), gives its login screen (`CoreApp.loginScreen`) and its server address (`HotelConfig.setServer(BuildConfig.GRMS_SERVER)`).
  The package of the restaurant app is `com.ratco.checkin.restaurant`: `restaurant/google-services.json` is a TEMPORARY copy of the file of the other apps with the new package name, replace it with the file of the app registered on Firebase.
* The door of a Zigbee lock is opened by `unlockRoomDoor`; the finished restaurant order clears the room flags on the server (`finishRestOrder`).

Still open for all apps: replace `MyKey.jks` and its passwords in `build.gradle` (the Tuya key and Firebase must get the new SHA-1/SHA-256), the Tuya app key in the manifest is required by the SDK.

## Controller app (done, compiles, setup tested on a phone)
- First start: the installer types hotel code + job number + password of an Admin/Reception employee. The app logs in, calls `roomsManagement/addControlDevice`, ends the staff login (`users/logout`) and keeps only the device pair (token + refresh token) in the encrypted prefs (`Api/DeviceSession`). The next starts need nobody.
- The device renews its pair when older than 3 days (refresh token rotation), signs in to Firebase with `deviceFirebaseToken` (renewed every 45 min) and takes the Tuya/lock account from `getSmartHomeAccount` into memory only (never saved; a hotel without an account still opens the rooms).
- Firebase paths are `<hotel>/Rooms/B../F../R..`, `<hotel>/ProjectVariables` etc.; the node name is saved at sign-in (`dev_node`) so the service and receivers can start alone.
- Door unlock goes through `roomsManagement/unlockRoomDoor` (server holds the lock cloud keys). Suites are not supported by that route.
- Releasing the locked screen (long press on the logo) and removing the device need an administrator login (`Api/StaffAuth`), used once and ended.
- ServerService is a foreground service of type `specialUse` (Android 14+ crashed without a type) and is no longer exported.
- Rules: devices now may write `<hotel>/ProjectVariables` (the controller mirrors the settings there) — `deploy/firebase.rules.json` must be republished.
- Not done: `CheckInIRControl` still signs Tuya cloud calls with the hard-coded `Tuya.clientId/clientSecret` (needs a server proxy); the layout is a tablet/wall design and looks stretched on a phone; Tuya device control could not be tested (demo hotel has no Tuya account).

## Controller: events log (2026-10-26)
- `Classes/EventLog` keeps what happens in the rooms in SQLite on the device (`events.db`): device events, scenario decisions (power, ac, presence), commands and system messages. Old rows are deleted after 7/14/30 days (default 14) and the table never passes 2,000,000 rows. Noise policy: battery only below 30%, no illuminance, connection changes always.
- `Activities/EventsActivity` shows them with filters (room, device kind, category, scenario, period, failed only, text) and a Clear button; opened from the Events button or by touching a room card.
- Remote monitoring (built, rules published and verified live): the reception page "Devices Monitoring" (GRMS Front, route `deviceMonitor`) writes `<hotel>/Monitoring` (kinds, scenarios, rooms, system flag, minutes, startedAt = server time). `Classes/RemoteMonitor` in the controller reads it and, only while it is on (time counted on the database server), copies the matching events to `<hotel>/EventLog` (a scenario brings all its devices: power = door+motion+power, ac = door+motion+ac, presence = door+motion). Copies older than 24 h are deleted by the controller; the local log is always on. Rules: Monitoring written by Reception/Admin/Installer, read also by the device; EventLog written by the device (and staff, to clear it), read by staff only.

## Controller: the watcher of the device events (2026-10-26)
When no event comes from the devices for a long time (12 min for up to 100 online devices, less for bigger hotels, 3x longer between 00:00 and 07:00) the service no longer kills the app at once. It climbs: 1) the listeners are registered again, 2) the smart home account is taken from the server again, the Tuya login renewed and the listeners registered again, 3) the app is started again (never more than once in 15 minutes; if the devices stay silent a message is written to ServerDevices/<device>/lastError for the reception). After every step it waits for an event. `INeedLoginListener` is now set (a session that ended renews the login by itself). The log keeps: the network changes (Wi-Fi / mobile data / lost, with or without internet), every decision of the watcher with the minutes of silence and the number of online devices. Not done: a canary device (an unused switch toggled on purpose to test the whole path) and the exemption from battery optimization / Wi-Fi lock.
- Canary (built, untested on real devices): `Services/ListenersCanary` turns the DND button of an empty room (status Ready, nobody inside, door closed, DND off, switch online) on through the cloud every 4 minutes of silence (it skips the test when a real event came in the last 4 minutes), off 5 seconds later, and waits 12 s for the event to come back through the listeners (the event is consumed, it is not shown as a guest DND). Two failures in a row in two different rooms start the cures of the watcher at once. A test that did not finish (app stopped) is closed at the next start. Everything is in the log under the scenario `canary`. The battery-saver exemption is asked once a week while it is not granted, and a Wi-Fi lock is held while the service works.

## Controller: general review fixes (2026-10-26)
- `Services/BootReceiver`: the app starts alone after the device is switched on (BOOT_COMPLETED / QUICKBOOT_POWERON / app update) when the device is set up. On some makes (Honor, Huawei, Xiaomi) the auto-launch of the app must also be allowed in the system settings. Not tested by a real reboot.
- `DefaultExceptionHandler`: no longer crashes on an exception without a message; the crash (class, message, first 3 lines of the stack) is written to the event log at once, and the app is started again by an alarm 3 seconds later. The external error posting is removed.
- Firebase log level is DEBUG only in a debug build. `Rooms` is no longer exported; the wrong `MyDeviceAdminReceiver` service entry and the permissions REBOOT / KILL_BACKGROUND_PROCESSES were removed.

## Controller: health strip, maintenance report, remote commands, reception alerts (2026-10-26)
- Main screen: a strip of chips (Internet, Database, Smart home, Events with minutes since the last one, Test of the events, Devices online/total, Service). `Classes/Health` keeps the state.
- `Activities/MaintenanceActivity`: devices offline now (with the time they went offline), low batteries of the last 7 days, failures of the last 24 hours.
- Remote commands: the reception page "Devices Monitoring" has a box per control device with buttons (run the test now, register the listeners again, renew the smart home login, load the devices again, restart the app). It writes `ServerDevices/<name>/command = {type, at, by}`; `Classes/RemoteCommands` runs it once if it is fresh (2 minutes, server time) and answers in `commandResult`. Rule added: staff (Reception/Admin/Installer) may write only that node. THE RULES MUST BE PUBLISHED AGAIN.
- Reception alerts: the main page of the reception shows a browser notification when a control device stops, has a problem, or its devices are not connected, and when it is back (again every 30 minutes while it lasts). The browser asks the permission at the first click.
- Not done: a push to phones / SMS (needs a decision on who is told), automatic update of the app (needs a fixed signing key and the APK on the server), nightly restart.

## Installer app (module `app`), phase 1 (2026-10-27)
- Login: hotel code + job number + password of an employee of the department Installer (`users/login` accepts `department=Installer`; the Reception login still refuses installers). The app gets its token, the Firebase token (rules by department) and the smart home account from the server; the list of projects of the old PHP page and the project password are gone. Requests go through `GrmsRequest` (hotel header + token); the database is the shared one with the node of the hotel and the new paths (`<hotel>/Rooms/B../F../R..`). The 27 `modifyRoom(s)*Installed` routes accept the Installer; the rules let the Installer write `Rooms/.../Buttons`. Manifest: no backup, only the login is exported.
- Not done yet: IR and lock calls still go straight to the Tuya cloud with the secret that is in the code (`IRManager`, `ZigbeeLock`, `RequestSignUtils`, `App.cloudSecret`): phase 2 moves them to a server proxy. The screens (rooms, devices, moods, lighting, IR, locks, buttons) compile but could only be tried up to the login: the demo hotel has no smart home account. New design (phase 3) and the alerts of the controllers (phase 4) follow.

## Installer app, phase 2: the cloud of the smart home through the server (2026-10-28)
- The server has `roomsManagement/tuyaProxy` (`TuyaCloudProxy`): the app (or a control device) says the method, the path and the body; the server signs the call with the account of the hotel and keeps the access token (cache). Allowed: `/v1.0|v2.0/infrareds/...` and the lock test (`/v1.0/devices/<id>/door-lock/password-ticket` and `.../password-free/open-door`); anything else is refused (422). Tokens: Installer, Admin or a control device. Data center: `https://openapi.tuyaeu.com` (`TUYA_BASE_URL`).
- Android: `Classes/TuyaProxyRequest` replaces the signed direct calls of `IRManager` and `ZigbeeLock` (installer app) and of `CheckInIRControl` (controller). The cloud client id and secret are no longer in any Android source file (`RequestSignUtils`, `App.cloudSecret`, `Tuya.clientSecret` removed). THE SECRET THAT WAS IN THE CODE IS EXPOSED: rotate it in the Tuya platform and put the new one in the server (`TUYA_CLIENT_ID` / `TUYA_CLIENT_SECRET`, or the hotel settings).
- Not tried on real devices (the demo hotel has no smart home account); covered by 6 server tests. 434 tests pass.

## Installer app, phase 4: alerts and commands for the control devices (2026-10-28)
- Server: `ControllerWatch` + `php artisan controllers:check` (every minute, in the scheduler) read `<hotel>/ServerDevices` and push the staff of the department Installer: a control device with no heartbeat for 5 minutes ("stopped"), a start problem (`lastError`) that lasts 10 minutes, or devices of the rooms not connected for 15 minutes. The same trouble is pushed again after an hour, and "Back to normal" when it ends. It needs the scheduler (cron `php artisan schedule:run` every minute) on the server.
- Installer app: after login the phone token is registered (`users/modifyUserFirebaseToken`, mirrored in ServiceUsers), notifications are asked, and the screen "Control devices" (button in the main screen, also reachable from the login when the hotel has no smart home account) shows each control device (running / problem / last signal / last command answer) and sends it the commands (`ServerDevices/<name>/command`: run the test, register the listeners again, renew the login, load the devices again, restart the app). The rule that lets the Installer write that node is in `deploy/firebase.rules.json` (publish it).
- Tried: the whole way on the demo hotel (the stopped controller was detected and a push reached the phone). Not tried: the commands from the installer app (rules not published yet).

## Installer app: central installer accounts (Phases A and B)

An installer of the platform logs in with a user name and a password and always a code of an authenticator app (`POST api/installer/login`). The first login gives the key of the app (`second_step` + `setup.secret`); the same login with the first code turns the second step on and shows 8 recovery codes once. He then sees only the hotels the platform administrator gave him (`GET api/installer/hotels`), chooses one (`POST api/installer/enter`) and from there the app works as for a hotel employee, with a token of that hotel and a shadow employee "<name> (GRMS installer)" in the staff list of the hotel. The session of the platform is kept in memory only (`App.installerToken`): the button "Switch hotel" of the rooms screen goes back to the list; a restart of the app asks for the login again.

A hotel employee of the department Installer still logs in with the hotel code, job number and password (and is audited as `hotel_user`).

Audit (visible to the platform administrator only, `GET api/admin/installer-audit`): the server writes every successful change of a member of the department Installer (and the calls of the Tuya proxy that change something); the app tells the server what it does with the smart home SDK and the database (`Classes/Audit.java` → `roomsManagement/installerAudit`, kept on the phone and sent later when there is no network): device.add/remove/sync, gateway.add, scenario.add/edit/rename/remove, double_control.add, button.rename.

## Check-in mood runner (controller) and suites

The controller runs the check-in mood of a booked room (`CheckinRunner`, decisions in `CheckinPlan`, tested in `CheckinPlanTest`), only in a hotel where `ProjectVariables/CheckinRunner` is `1` in the database (off when missing). Mood not active: power saver -> power by card, no saver -> nothing. Mood active: power on first (when "Turn Power On" is ticked), then lights, curtains, AC, and after `CheckInModeTime` minutes back to power by card (saver) or power off (no saver, the power scenario takes over). New optional key `onFirstDoorOpen` in the `CheckinActions` JSON (reception: Project settings): run at the first opening of the door instead of at the booking (a room without a door sensor runs at the booking). When the whole suite is booked (`SuiteStatus` 2) the suite runs the same plan once for its own devices (power, curtains, AC; no lights step yet). Rooms booked separately leave the suite alone.

Suite devices are named `Suite<number><Type>` and live under `Devices/Suite<n>` and `DevicesData/Suite<n>` in the database; the installer app shows suites among the rooms.

## Check-out mood of the controller (2026-11-15)

When a room goes from occupied (`roomStatus` 2) to "needs preparation" (3) the controller runs `CheckoutMood.start(room)` (before this the class was empty and nobody called it; its `active` value was also never kept, so the mood always looked off):
* **Mood not active** (`ProjectVariables/CheckoutModeActive` = 0): the power goes at once. `PoweroffAfterHK` = 0: power off; 1: power by card.
* **Mood active:** the lights (every light switch of the room), the curtains and the air conditioners are switched off / closed at once, as ticked in the checkout actions; when `CheckoutModeTime` minutes are over the power goes **off**, as the last step (when "Turn Power Off" is ticked). A room that was booked again in the meantime keeps its power (`roomStatus` 2 again cancels the wait).
* **Suites:** a suite with its own devices (`Suite<n>...`) does the same, once for the suite (not once per member room), when none of its rooms is booked any more (checked 4 s after the first room goes to "needs preparation"; a room booked again cancels it). IR air conditioners are not switched off by this mood (only the AC modules).
* Also removed (2026-11-15, by the owner's decision): the code for single rooms (109, 110, 104, 210, 211) in the motion listener of `Room`, and all code for single projects (`apiTest`, `P0001`...`P0007`): the test-project home filter (`Tuya`, `Login`, housekeeping `MainActivity`), the `apiTest` service-buttons read (`CheckinServiceSwitch`), the `P0007` check-in branch (`CheckInMood`), the unused `turnOffPathRoomLights` / `turnOffAllPathRoomLights` / `inActivateMood` of `Room`, and the share-devices long-press with hard-coded e-mails in `RoomManager`. Only the debug-only `RoomsPreview` mock stays.
