# The administration dashboard (operators)

For the people who run the platform and see all the hotels. Not part of any hotel: its own login, its own sessions, its own API (`/api/admin`), its own app (`D:\CheckinBooking\GRMS Admin`, Angular 18).

## Decided with the owner (2026-10-22)
* A separate application (not a Blade page of the backend).
* The numbers are kept in a table of their own, one row for each hotel and day (`hotel_metrics_daily`), taken every hour by `metrics:collect`.
* The second step (a code from an authenticator app) is **optional**.

## Login and sessions
* `POST /api/admin/login` (`email`, `password`, `code`): wrong tries are counted for the email and for the address (5 in a row lock the login for 15 minutes, even with the right answers); an email that does not exist, a wrong password and a stopped operator get the same answer. With the second step on, the password alone answers `401` + `second_step: true`; the code is the 6 digits of the app (RFC 6238, a code is good once) or one of the 8 recovery codes (each once).
* The session is a token of 64 characters, only its SHA-256 is kept; it ends after `ADMIN_SESSION_HOURS` (12) without use. The token of a hotel does not open `/api/admin` and the token of an operator opens nothing in a hotel.
* `POST /2fa/setup` (a secret and the text of its QR code), `/2fa/enable` (the first code; answers the recovery codes, once), `/2fa/disable` (password + a code), `/password` (the other sessions end).
* Operators: `php artisan admin:create <email> <name> [--password=] [--reset] [--no-second-step]`.

## What the dashboard shows and does
* `GET /summary`, `GET /hotels` (the numbers of the last day taken and the flags of **attention**: stopped, numbers old, PMS items waiting for a decision, PMS backlog, tablets offline, no comparison with the PMS for 2 days), `GET /hotels/{id}` (30 days of history, what is set up - never a secret).
* `POST /hotels` (adds a hotel: the project password and the secret of the tablets are shown once; the same code as `php artisan hotel:create`), `POST /hotels/{id}/active`, `POST /hotels/{id}/enrollment`.
* The link with a PMS: `GET|POST /hotels/{id}/pms` (protocol, id at the PMS, address, currency, tax, mode of each flow), `POST /hotels/{id}/pms/credentials` (`rotate` shows the new keys once, `revoke`).
* Every change is written in `admin_audit` (who, which hotel, what, from which address).

## Not done yet
* Seeing the log of `admin_audit` in the app; more numbers (SMS sent, errors of the apps); the list of the operators from the app (they are made by the command).

## Nothing is left to a command on the server (added 2026-12-03)

Everything an operator needs is done from the dashboard. The commands (`admin:create`, `hotel:admin`, `pms:credentials`...) stay for emergencies and for the tests, no routine step needs them.

Every action below is written in `admin_audit`. The ones marked * ask for the **password of the operator** again (`confirm_password`): somebody at a screen that was left open can not do them. Five wrong passwords stop the confirmation for ten minutes.

| Where | What |
|---|---|
| Hotel > Keys of the link * | make the keys here (shown once), **type the keys that the PMS made** (key id + secret of each direction, kept encrypted, never shown again), stop the keys. `POST /hotels/{id}/pms/credentials` with `action` = `rotate`, `set` or `revoke` |
| Hotel > Administrators of the hotel * | add an administrator of the reception (name, job number, mobile, a typed password or one made here and shown once), new password, remove. `GET/POST /hotels/{id}/admins`, `/admins/{employee}/password`, `/admins/{employee}/delete` |
| Hotel > Rooms linked to the PMS | link every code of the PMS that matches a room number (works in any mode, nothing else is brought in or sent), or link / unlink one room by hand. `GET /hotels/{id}/pms/rooms`, `POST .../rooms/link`, `POST .../rooms/set` |
| Hotel > Guest app | on / off (the codes of the reservations go to the guests only when it is on). A hotel made in the dashboard starts with it **on**. `POST /hotels/{id}/guest-app` |
| Operators * | add an operator, new password (his sessions end), stop / allow again (nobody stops himself), reset the second step. `GET/POST /operators`, `/operators/{id}/password`, `/active`, `/2fa/reset` |
| Installers | already there: add, new password, second step, hotels |
