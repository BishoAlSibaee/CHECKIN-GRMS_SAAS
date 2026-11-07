# Many hotels, one project

One installation serves many hotels. Every request works for exactly one hotel
and only sees the rows of that hotel.

## How a request finds its hotel

`App\Http\Middleware\ResolveHotel` runs for every API route and looks, in this order, at:

1. the host of the request, matched with `hotels.domain` (for example `grand.example.com`)
2. the `X-Hotel` header, matched with `hotels.slug`
3. `TENANCY_DEFAULT_HOTEL` in `.env` (a hotel id). **Leave it empty in production.**

No hotel found gives `400`, an inactive hotel gives `403`. The hotel is available
as `App\Support\Tenant::hotel()` / `Tenant::id()` while the request runs.

## Add a hotel

```
php artisan hotel:create "Grand Riyadh" --domain=grand.example.com --country=SA
php artisan hotel:list
php artisan hotel:settings <id or slug>     # only for a hotel that has no settings row
```

`hotel:create` also creates the settings row of the hotel (`projectsvariables`) and
prints its project password once.

Each hotel has its own Firebase path (`hotels.firebase_prefix`, default is the slug).
All hotels share one Firebase account: the address of the database (`FIREBASE_DATABASE_URL`) and the service account file (`FIREBASE_CREDENTIALS_FILE`) are in `.env`.

## What is isolated

Models of the tables listed in `config/tenancy.php` use the trait
`App\Models\Concerns\BelongsToHotel`:

* queries only return the rows of the current hotel
* a new row always gets the current hotel, whatever value the code puts in the column
* `Model::forHotel($id)` and `Model::allHotels()` look at other hotels on purpose (administration only)

Numbers that must be unique (room number, suite number, building number and name, job number,
client mobile) are unique **inside a hotel**.

In validation rules use `tenant_unique:table,column[,ignoreId]` and `tenant_exists:table,column`
instead of `unique:` and `exists:`. The normal rules look at every hotel.

## When you add a table or a route

* A table that belongs to a hotel: add a hotel column (`hotel_id`), add the table to
  `config/tenancy.php` and use `BelongsToHotel` in its model. Put the hotel first in its indexes.
* A route: put it in a group that has the `api` middleware, `tests/Feature/HotelResolutionTest`
  fails when a controller route does not know its hotel.
* Never use `DB::table()` or raw queries on a hotel table, they skip the isolation.
* Code that runs outside a request (commands, queued jobs) has no hotel: wrap it with
  `Tenant::runAs($hotel, function () { ... })`.

## Tests

```
php vendor/bin/phpunit
```

The tests use the database `grms_test` (see `phpunit.xml`) and rebuild it themselves.

## Accounts of outside services (per hotel)

Every hotel can have its own account for a service, saved in `hotel_integrations` (secrets are
encrypted). A hotel that has nothing saved uses the account of the whole installation (`.env`,
see `config/services.php`).

| Service | Own account of a hotel | Installation account (`.env`) |
|---|---|---|
| SMS to the guest | url, sender name, token, message text | `SMS_URL`, `SMS_SENDER`, `SMS_TOKEN`, `SMS_TEMPLATE` |
| Door locks (Tuya) | client id and secret | `TUYA_CLIENT_ID`, `TUYA_CLIENT_SECRET`, `TUYA_BASE_URL` |
| WhatsApp codes (Authentica) | key | `AUTHENTICA_API_KEY`, `AUTHENTICA_URL`, `AUTHENTICA_FALLBACK_EMAIL` |
| Firebase | one account for all hotels | `FIREBASE_*` |

```
php artisan hotel:integration grand-riyadh                              # show what the hotel uses
php artisan hotel:integration grand-riyadh --sms-sender=GRAND --sms-token=ask
php artisan hotel:integration grand-riyadh --clear=sms                  # back to the installation account
```

The message text of the SMS is a template: `Welcome to {hotel} your password is {password}`.

A hotel can turn a channel off: `--sms=off` (no SMS) or `--otp=off` (no WhatsApp code). A hotel in Syria,
where no SMS provider is chosen yet, uses `--sms=off` and gets the password by the Authentica WhatsApp code only.

Code that talks to these services uses `App\Services\SmsService`, `TuyaService` and
`AuthenticaService`. They pick the account of the current hotel (`->forHotel($hotel)` for another one).
Do not call the providers directly from a controller.

### Door locks: the server signs

The secret of the Tuya account never leaves the server and is not part of `getProjectVariables`.
`getTuyaToken`, `getTuyaTicket` and `unlockWithoutPassword` sign the call themselves when the app
sends no `signed` / `sign`. An app that still signs by itself can send its signature, it is passed on.

## The queue and the server

SMS, one time codes and push notifications are jobs for a queue worker (Redis + Supervisor on a VPS), see
[deployment.md](deployment.md). On a development machine `QUEUE_CONNECTION=sync` runs them at once, no Redis needed.

## Firebase database

See [firebase.md](firebase.md): a database of its own, closed to everybody except the server, which uses the service
account. All calls go through `App\Facades\Firebase`.

## Push notifications (FCM)

All pushes go through `App\Services\FcmService` (the HTTP v1 API, certificate of Google always checked).
One Firebase account is used for all hotels: the service account file named by
`FIREBASE_CREDENTIALS_FILE` in `.env` (a path relative to `storage/app`). Do not call `fcm.googleapis.com`
from a controller. `send()` answers in the shape the old API used (`success`, `failure`, `results[0].error`),
so the callers did not change. The login key is cached for about an hour.

Every push has high priority by default (`android.priority = HIGH`): an Android phone in Doze (asleep) holds back
normal priority messages until it wakes by itself. Pass `['priority' => 'normal']` or a `ttl` (seconds the message
is kept for a phone that is off) as the 4th argument of `send()` when a message may wait.

Try a device: `php artisan push:test <fcm token>` (`--data-only` sends what the room tablets receive,
`--normal` sends with normal priority to compare).

## Shared tables

`facilitytypes` (facility kinds) and `elevator_floors` (the names of the floors an elevator can stop at,
the same in every building) are lists every hotel uses, they have no hotel column on purpose.

## Not done yet

* The administration dashboard
