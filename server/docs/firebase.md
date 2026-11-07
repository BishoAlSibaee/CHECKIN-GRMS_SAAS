# Firebase

This installation uses **its own** Firebase Realtime Database, closed to everybody except the server.
(The database of the older projects is not used here and is not touched.)

## 1. Make the database

In the Firebase console: create the project (or use a project you own) and add a Realtime Database.
Pick the region close to the hotels (Saudi Arabia / Syria), not the default one.

Set the rules to deny everything:

```
{
  "rules": {
    ".read": false,
    ".write": false
  }
}
```

The server is not blocked by rules: it uses the service account (an administrator).

## 2. Tell the server

Project settings > Service accounts > Generate a new private key. Put the file in `storage/app/json/` and set in `.env`:

```
FIREBASE_DATABASE_URL=https://<your-database>.firebasedatabase.app
FIREBASE_CREDENTIALS_FILE=json/<the file name>.json
```

The service account must belong to the Firebase project that owns the database.
The same file is used for push notifications (`FcmService`).

## 3. Check

```
php artisan firebase:check
```

It checks that the server can write, read and delete with its key, and that a request **without** a key
is refused. It writes a small probe under `_check/` and deletes it. Run it again after every change of rules.

## How the server uses it

All the calls go through `App\Facades\Firebase` (`App\Services\FirebaseDatabase`), never through `Http::`:

```php
Firebase::get($this->firebaseUrl.'/'.$path.'.json');
Firebase::retry(3, 100)->patch($this->firebaseUrl.'/'.$path.'.json', $data);
```

It answers with the normal response object. Every call carries the access key of the service account
(cached for about an hour). When `FIREBASE_DATABASE_URL` is not set nothing is sent and the call answers
503 (there is no default address on purpose). A test fails if a controller calls the database with `Http::`.

## One node for each hotel

A hotel has **one** node at the root of the database, named by `hotels.firebase_prefix` (`$this->projectName`),
and everything of the hotel is a child of it:

```
<prefix>/
  Rooms/B1/F2/R201        the rooms (building / floor / room): state, orders, message, loading, power status...
  Devices/<room>/...      the commands to the devices of a room (the reception app writes 1, the device sets it back to 0)
  DevicesData/<room>/     what the devices of a room report
  Moods/<room>/           the moods (scenes) of a room
  MoodsManagement/        the moods the reception creates
  CardIssuers/<number>    the door cards programs: card/action, action_result, action_error
  ServerDevices/<name>    the control devices (status, token)
  ServiceUsers/<job>      the staff (name, department, device token, no password, no login token)
  ProjectVariables        the settings of the hotel
```

In the old project the hotel and the node were written together (`<hotel>/B1/F1/R101`, `<hotel>Devices`, `<hotel>CardIssuers`...): **every app has to use the layout above.**

This makes the rules of the apps simple and safe: a user may read the node whose name is the hotel in his token,
compared whole (`$hotel == auth.token.hotel`), so no hotel can see another one, whatever the names are.
The name must be 2 to 60 characters, letters, digits, `-` and `_`, starting with a letter, and not used by another
hotel (`App\Rules\FirebasePrefix`, checked by `hotel:create`). Names that start like each other (`hotel1`, `hotel10`)
are allowed on purpose.

In the code every path starts with `$this->projectName.'/Rooms/B'` or `$this->projectName.'/ServiceUsers'` and so on,
never with the name and a letter directly. A test fails when a path is built another way.

## Speed

Every call to Firebase is a round trip (about 430 ms from a PC in Saudi Arabia to a database in Singapore, measured
with `php artisan firebase:latency`; the first call of a process also opens the connection and costs about 1.1 s).
So the **number of calls** decides how slow a request is:

* `Firebase::updateMany([...path => value...])` changes many places in one call (a multi-location update,
  400 places per call). Use it instead of a loop that calls Firebase for each room. A floor of rooms
  (`addFloorRooms`, `addOneFloor`) and the settings of the whole hotel (`setTemperature`, `setWelcomeMessageInDBs`...)
  are one call now.
* The calls of one request share one connection (the shared handler in `FirebaseDatabase`).
* The token of a room is read once per request, and the welcome message comes from the database (`rooms.WelcomeMessage`).
* A reservation of a room makes 2 calls to Firebase, it made 5.

`tests/Feature/FirebaseSpeedTest.php` counts the calls so they do not grow again. When you write code that touches
many rooms, count the calls. Still one call per room: checkout, reservation of a suite, deleting a suite
(they work on the few rooms of one reservation).

`php artisan firebase:latency` times the calls from the machine it runs on: run it on the production server, and
again with a database in another region, to choose both.

## How an app gets in: the Firebase custom token

With the rules closed an app can not read the database by itself. After its login on the server it asks the server for a custom token and signs in to Firebase with it:

1. the app logs in to the server as always (`users/login` gives `my_token`),
2. `POST /api/users/firebaseToken` (with that token) answers `{ "token": "<custom token>", "hotel": "<prefix>", "expires_in": 3600 }`.
   The token is signed by the server with the key of the service account and carries the claims `kind` (`staff`), `hotel` (the node of the hotel) and `dept` (the department),
3. the app calls `signInWithCustomToken(token)` (Firebase Auth). Firebase keeps the session and renews its own keys; the custom token is asked again only after a new login,
4. the rules of the database read the claims: `auth.token.hotel === $hotel`, `auth.token.kind`, `auth.token.dept`.

`deploy/firebase.rules.json` is the file of rules (staff): the staff of a hotel read the nodes that belong to it; reception and the administrators also write the commands to the
devices (`Devices`), the moods, the cards and the message / loading of a room; the server alone writes everything else; nothing is open for the whole node of a hotel. Put it in
the Firebase console (Realtime Database > Rules > Publish) and run `php artisan firebase:check` again.

The other apps get the same kind of token when they are adapted (a room tablet: its room; a control device: its rooms; a guest: his rooms; a facility user: his facility), each with its own
rules. A staff member who is logged out or deleted keeps a Firebase session until its keys end (about an hour): the server does not read the database for him any more, and the apps
sign out of Firebase when they log out.
