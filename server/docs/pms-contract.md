# GRMS <-> PMS integration contract (v1, APPROVED by the owner on 2026-10-21)

Status: approved by the owner section by section on 2026-10-21 (the Arabic translation `pms-contract.ar.md` was used for the review; this English file is the reference). A change needs the owner's approval again. Work needed in GRMS before the link: `grms-changes-for-pms.md`.
Scope: this is the **neutral contract of GRMS**, not the private contract of one PMS. The PMS of the owner (`checkin-pms.com`) is the first and reference implementation (a "native" driver); the popular PMS the owner wants to link (Opera Cloud, Protel, Nazeel, Zaer) are linked through **drivers** that translate their own interfaces to this contract (section 11). Nothing in sections 1-10 may depend on how one PMS works.

## 1. Roles
* **PMS** is the source of truth for reservations, guests and folios (and the fiscal/tax invoice required by the local regulation of each country).
* **GRMS** is the source of truth for the state of the rooms (housekeeping, out of service, orders of the rooms).
* In a hotel linked to a PMS (`mode = pms`) the reception of GRMS does not create reservations: they arrive from the PMS.

## 2. Transport and security
* HTTPS, JSON (UTF-8), one base address per side: `https://<grms>/api/pms/v1/...` and `https://<pms>/api/grms/v1/...`.
* Every request is signed with HMAC-SHA256. One **integration credential per hotel and per direction**: `key_id` (public) and `secret` (never sent, never logged).
  Headers: `X-Key-Id`, `X-Timestamp` (unix seconds), `X-Signature` = hex of `HMAC_SHA256(secret, X-Timestamp + "." + raw_body)`.
  The receiver refuses a timestamp that differs by more than 5 minutes and a signature that does not match (401). Secrets can be rotated per hotel; a credential can be revoked at once.
* The credential is **not** a user login: the staff tokens of GRMS end after 12 hours without use and belong to a person, they are not used for the integration.
* Rate limit per credential. No personal data in the logs (the id number of a guest is never written in clear).

## 3. Identifiers
* **Hotel:** each side keeps a mapping `pms_hotel_id <-> grms_hotel` (GRMS: `hotels.id`/slug). A PMS tenant with several hotels has one credential and one mapping per hotel. Every message carries `hotel.pms_id`.
* **Room:** `room.code` is the code of the PMS (string, as the PMS writes it, never stripped), `room.number` the number GRMS shows. GRMS keeps a table `pms_room_map` (code <-> number); a room that is not in the table is refused with `unknown_room` (no guessing by removing letters).
* **Reservation:** `reservation.id` (PMS id, string) and `reservation.confirmation_code`. GRMS keeps `external_id` and `source = pms`.
* **Guest:** `guest.id` (PMS id) with the data below. Mobile numbers travel in **international form**: `+966512345678` (not local with a leading 0).
* Dates: `YYYY-MM-DD`; moments: ISO 8601 with offset (`2026-10-19T14:05:00+03:00`); the hotel time zone is a property of the hotel, check-out time included.
* Money: integer **minor units** (halalas) and a currency code: `{ "amount": 1250, "currency": "SAR" }` = 12.50 SAR.

## 3b. Enumerations (closed lists; a value outside the list is refused with `invalid_value`)
| field | allowed values |
|---|---|
| `reservation.status` | `confirmed`, `pending`, `cancelled`, `no_show` (payment status and checked-in/out are NOT part of it: they are the events `stay.*`) |
| `guest.id_type` | `id`, `passport`, `residence_permit`, `other` |
| charge `department` / item `category` | `restaurant`, `cafe`, `laundry`, `room_service`, `minibar`, `other` |
| housekeeping `status` | `dirty`, `clean`, `inspected`, `out_of_order` |
| charge `status` (answer) | `posted`, `rejected` |
Rules: a PMS with fewer states maps several of ours to one (declared in `housekeeping_states` of its driver, section 11); GRMS sends `inspected` only for hotels where the flow is switched on. The reservation `status` the PMS keeps internally (payment, deposit...) is mapped by the driver; `no_show` and `cancelled` free the rooms.

## 4. Event envelope (both directions)
```json
{
  "id": "5f0c6c7e-....-uuid",
  "type": "stay.checked_in",
  "version": 3,
  "occurred_at": "2026-10-19T14:05:00+03:00",
  "hotel": { "pms_id": "17" },
  "data": { }
}
```
* `id` is unique and stable: **the same id is processed once** (a repeat answers `duplicate`, not an error).
* `version` grows with every change of the same reservation/room; an event with an older version than the one applied is ignored (`stale`). Events may arrive late or out of order. A PMS that has no version builds one in its driver (a counter per entity kept by the sender, or `updated_at` with a sequence number): the contract needs it monotonic, not that the PMS invents it.
* One request carries 1..50 events: `{ "events": [ ... ] }`. The answer is `202` with one result per event: `accepted`, `duplicate`, `stale` or `rejected` + a `reason`. `2xx` means "received"; the work is done afterwards.
  The shape of the answer is exactly this (the field is `status`, not `result`; `reason` only for `rejected`, one entry per event, in any order, matched by `id`):
  ```json
  { "results": [ { "id": "5f0c6c7e-....", "status": "accepted" },
                 { "id": "9a1b2c3d-....", "status": "rejected", "reason": "unknown_room" } ] }
  ```
  A sender that finds no entry with the `id` of an event keeps that event and sends it again (`no_answer_for_the_event`).
* The sender keeps every event until it was accepted (outbox) and repeats with growing delays (10 s, 1 min, 5 min, 30 min, 2 h, 6 h, then a review queue visible in the dashboard). A `4xx` other than 408/429 is not repeated (`rejected`).
* **Events of a reservation or a room carry the whole state** at that moment (not only the change), so they do not depend on the order in which they arrive.
* **A newer event replaces an older one that is still waiting** for the same reservation or room: the sender drops the old one and sends the latest (a reservation that was never delivered and is then cancelled is delivered as cancelled only; GRMS never creates it and never sends a code to the guest).
* **The receiver remembers the last `version` of every entity, also of one it did not know**: a `cancelled` of version 2 that arrives before the `created` of version 1 makes the late `created` stale.
* One request is sent when the event happens (normally one event). Up to 50 events travel together only when a backlog has built up (after an outage, a first synchronisation, the nightly reconciliation); the sender never waits to fill a batch.
* **Where failures are seen:** an event that could not be sent shows on the reception screen of the sending system; an incoming event that was refused (unknown room...) shows to the hotel manager in GRMS, who fixes the mapping; the administration dashboard shows the health of all hotels.

## 5. PMS -> GRMS (`POST /api/pms/v1/events`)
| type | data |
|---|---|
| `reservation.created` / `reservation.updated` | `reservation` (below). One event carries **all the rooms** of the reservation |
| `reservation.cancelled` | `reservation.id`, `rooms[]` (all, or the cancelled ones), `reason` |
| `stay.checked_in` | `reservation.id`, `rooms[]` with `checked_in_at` |
| `stay.checked_out` | `reservation.id`, `rooms[]` with `checked_out_at` |
| `stay.extended` / `stay.shortened` | `reservation.id`, `rooms[]` with the new `check_out_date` |
| `room.moved` | `reservation.id`, `from_room`, `to_room`, `moved_at` |
| `guest.updated` | `guest` |
| `room.blocked` / `room.unblocked` | `room`, `reason` (PMS puts a room out of order) |

```json
"reservation": {
  "id": "9001", "confirmation_code": "ABC123", "status": "confirmed",
  "check_in_date": "2026-10-19", "check_out_date": "2026-10-22",
  "primary_guest": { "id": "55", "first_name": "Ali", "last_name": "Omar", "mobile": "+966512345678", "email": "a@example.test",
                     "id_type": "id", "id_number": "1234567890", "nationality": "SA" },
  "rooms": [ { "room": { "code": "0107" }, "room_type": "Deluxe", "check_in_date": "2026-10-19", "check_out_date": "2026-10-22", "guests": 2 } ]
}
```
**Suites (approved by the owner, 2026-11-05).** At the PMS a suite is a group of rooms booked together; GRMS has the same idea (a suite is made of rooms, with its own rules when the *whole suite* is booked: the power and the air conditioner of the rooms and the service switch follow the suite, which is different from the same rooms booked one by one). The two cases can not be told from `rooms[]`, so the reservation carries an **optional** marker:
```json
"reservation": { "...": "...", "suite": { "id": "12", "number": "450" },
                 "rooms": [ { "room": { "code": "401" } }, { "room": { "code": "402" } } ] }
```
* `suite` present = a whole-suite booking: `rooms[]` lists **exactly the member rooms** of that suite (GRMS checks them against the suite it linked in the first synchronisation; a different list answers `rejected` + `suite_mismatch`; a suite it does not know `unknown_suite`; a suite and ordinary rooms in one reservation `suite_must_be_alone`). `suite` absent = ordinary rooms, even when they are the members of a suite.
* Everything else stays **per room code**: `stay.*`, `room.housekeeping_status_changed`, `room.blocked/unblocked` use the codes of the member rooms; GRMS never sends an event with a suite code. The snapshot of the PMS lists its suites: `"suites": [ { "id": "12", "number": "450", "rooms": ["401", "402"] } ]`.
* **A move that involves a suite** (suite -> another suite, suite -> ordinary rooms, ordinary rooms -> a suite) is one `reservation.updated` that carries the **final state of the stay**: the new `rooms[]` and the new `suite` (absent when the stay is now ordinary rooms). A PMS that moves room by room sends it **after the last room was moved**: the reservation event waits a few seconds (default 5 s; "a newer event of the same reservation replaces an older one that is still waiting", section 4, so the half-moved states are never sent). GRMS compares the new state with the one it has for a stay that is on, and moves the whole stay at once (the old suite or rooms go out dirty, the new ones are taken, the guest and his controls follow, the move is written in the log with `source = pms`). It is refused, and goes to the review screen, when the new rooms are not free or the suite does not match (`room_not_free`, `suite_mismatch`).
* A `room.moved` of one room of a stay that is (or becomes) a whole suite is refused with `suite_move_unsupported` (a safety net: the PMS must not send it for such a stay), as is a `reservation.cancelled` of only some rooms of a whole-suite stay (`suite_partial_cancel`).

What GRMS does: creates / updates the reservation with `source = pms`, makes the code of the guest and sends it by SMS and WhatsApp when the guest app is on, moves the rooms, closes the stay.

## 6. GRMS -> PMS
**Events** (`POST /api/grms/v1/events`; a PMS that lacks one of them declares it in its driver capabilities):
| type | data |
|---|---|
| `room.housekeeping_status_changed` | `room`, `status` = `dirty` \| `clean` \| `inspected` \| `out_of_order` (section 3b), `changed_at`, `by` (name or code of the employee, optional) |
| `room.occupancy_changed` | `room`, `occupied` (true/false from the sensor), `changed_at` (optional, per hotel) |
| `maintenance.requested` | `room`, `description`, `priority` (optional) |

**Charges** (synchronous, because the order must know at once if it was taken): `POST /api/grms/v1/charges`
```json
{ "charge_id": "uuid (idempotency key)", "reservation_id": "9001", "room": { "code": "0107" },
  "department": "restaurant", "source_order_id": "4521", "occurred_at": "2026-10-19T20:11:00+03:00",
  "items": [ { "code": "FNB-001", "description": "Omelette", "quantity": 2, "unit_price": { "amount": 1200, "currency": "SAR" } } ],
  "total": { "amount": 2400, "currency": "SAR" }, "prices_include_tax": true }
```
* The same `charge_id` is posted **once**; a repeat answers the first answer (`200`, same `folio_entry_id`).
* Answer: `200 { "status": "posted", "folio_entry_id": "..." }` or `422 { "status": "rejected", "reason": "..." }` with one of
  `reservation_not_found`, `guest_checked_out`, `room_mismatch`, `unknown_item_code`, `folio_closed`, `invalid_amount`.
  A rejected charge is not repeated: it goes to a review screen of GRMS (reception decides: post by hand, move to another room, cancel).
* `DELETE /api/grms/v1/charges/{charge_id}` voids a posted charge (idempotent).
* **When a charge is posted:** when the order arrives (is placed), not when it is delivered. An order that is cancelled afterwards sends the `DELETE` by itself. A housekeeping change is sent at every change (not only the last states).
* A hotel without a PMS keeps its charges inside GRMS; nothing is sent.
* The PMS keeps the tax and the fiscal invoice (whatever the local regulation asks); GRMS sends the item, the quantity, the price and says whether the price includes tax (`prices_include_tax`). **GRMS never computes tax.** It may relay the rate the hotel configured (`tax_rate_percent`, optional per item) for a PMS that wants a net price; a driver whose PMS can not take a tax-inclusive price declares `tax_inclusive_prices = false`.
* Every item carries a neutral `category` (the enum of `department` below) and an optional `code`. The **code is opaque**: it is whatever the PMS of the hotel uses (a transaction code, a ledger account, a category id). GRMS keeps `pms_item_map` (menu item / service <-> code, per hotel, filled with the accountant); a PMS that classifies by category only maps `category` itself and ignores `code`.

## 7. Reconciliation
* `GET /api/pms/v1/reconcile?date=YYYY-MM-DD` (GRMS) and `GET /api/grms/v1/reconcile?date=...` (PMS): the list of the reservations in house that day and of the charges posted that day, with ids and totals, and (for **today of the hotel only**) the current state of the rooms.
* The shape is exactly this on both sides (`rooms` are the room codes of the PMS, as strings; amounts in minor units; only the reservations that are not cancelled, not closed and whose stay covers the day: `check_in_date <= date < check_out_date`; only the charges that are posted, not voided, and were posted on that day):
  ```json
  { "date": "2026-11-04",
    "reservations": [ { "id": "6", "check_in_date": "2026-11-04", "check_out_date": "2026-11-06", "rooms": ["201"] } ],
    "charges": [ { "charge_id": "5d0985f4-....", "reservation_id": "6", "total": { "amount": 3600, "currency": "SAR" } } ],
    "rooms": [ { "code": "201", "status": "occupied" } ] }
  ```
* **`rooms` (added 2026-11-09, approved by both owners):** one entry for each room linked in `pms_room_map` (`code` = the PMS room code, a string) with `status` from the closed list `occupied` | `dirty` | `clean` | `out_of_order` (`occupied` wins over the housekeeping states; `inspected` counts as `clean` when compared). It is the state **now**, so it is given and compared only when `date` is today of the hotel; for another day the key is left out. A side that sends no `rooms` (an older PMS) is simply not compared for rooms. Mapping of the native PMS: `occupied` = `occupied`, `preparation` = `dirty`, `available` = `clean`, `out_of_service` = `out_of_order`. GRMS stays the only source of cleanliness: the comparison shows differences, it does not move a state in either direction by itself.
* A daily job on each side compares both lists and writes the differences (missing, different dates, different totals, different room state) for review; nothing is corrected by itself.
* The job runs every night at 03:00 in the time zone of the hotel. It compares reservations, charges and (for today) the state of the rooms. The kinds of difference are `reservation_missing_in_grms`, `reservation_missing_in_pms`, `dates_differ`, `rooms_differ`, `charge_missing_in_grms`, `charge_missing_in_pms`, `amount_differs`, `room_status_differs`, `room_missing_in_grms`, `room_missing_in_pms`. A difference of a room is marked solved by the next comparison that no longer finds it. The same comparison can be asked at any time (`php artisan pms:reconcile <hotel>` or the dashboard), for example right after a hotel goes back to the link (protocol `v1`) following an outage, to see at once which rooms must catch up. Every difference is shown, however small. The hotel manager of each side sees them in the morning; the administration dashboard shows a summary for the operator.

## 8. Operation modes (per hotel, on the GRMS side)
`off` (nothing is sent or accepted) -> `shadow` (events are accepted, stored and answered, **nothing changes** in the hotel; charges are logged and not sent) -> `live`. Each flow (reservations, stays, housekeeping, charges) can be switched on by itself.

Rollout policy (decided with the owner): every new hotel goes `shadow` -> reservations and stays `live` -> housekeeping `live` -> charges `live`, about a week per step (shorter if clean). Only the operator changes the mode (a command now, the administration dashboard later); the hotel manager has an emergency `off` button, and the operator is notified at once when it is pressed. Going back to `off` deletes nothing.

## 8b. First synchronisation (a hotel whose PMS already works and joins GRMS)
A command / dashboard action, run **before `shadow`** and repeatable at any time (events are idempotent by `id` and `version`, so a second run changes nothing that is already right):
1. **Suites:** the PMS lists its suites (`suites` in the snapshot, section 5); GRMS links each to its own suite with the same number (`pms_suite_map`) and reports a suite it does not have or whose member rooms differ.
2. **Rooms:** the PMS sends its list of rooms (code, number, type, floor/building); GRMS proposes the `pms_room_map` (a code that matches a GRMS room number is linked by itself, the rest is left for the manager to map) and creates the missing room types.
3. **In-house guests:** the reservations with a guest in the house now arrive as `reservation.created` + `stay.checked_in` (marked `sync = true`). Sending them a code is an **option of the sync** (default: no code, the guest is already inside; reception can send a code to one guest or to all from a screen).
4. **Upcoming reservations:** the next N days (default 60, adjustable) arrive as `reservation.created` in the state *upcoming* (section 1 of `grms-changes-for-pms.md`); the code goes out when the reservation is created, as in section 5.
5. **Items:** the PMS sends the list of its revenue codes to fill `pms_item_map` (the accountant links menu items to codes).
6. **Room states to the PMS (added 2026-11-09):** GRMS sends `room.housekeeping_status_changed` for every linked room (`clean`, `dirty` or `out_of_order`; an occupied room is not a state of housekeeping and is told by the stays), so a room the PMS knows differently catches up. The same step runs again whenever the sync is run again, for example when a hotel returns to the link (protocol `v1`) after an outage. It follows the mode of the housekeeping flow (`shadow` keeps the events and does not send them; with a report only run nothing is sent).
7. The result is a report: how many rooms linked / not linked, reservations created, refused (with reasons). In `shadow` mode the sync only produces the report and changes nothing.
After the sync the first nightly reconciliation (section 7) must show no difference before `live` is switched on.

## 9. Migration from earlier links
A PMS that was linked before this contract (the native driver) keeps its old routes working during the move and switches hotel by hotel: see `docs/pms-native-driver-notes.md`.
* **The switch.** Each hotel has one setting on the GRMS side, `pms_protocol` = `legacy` or `v1`, changed by the operator (a command now, the administration dashboard later) and mirrored by the same setting per hotel in the PMS. Exactly one protocol is active for a hotel: the other one's routes answer `409 other_protocol` for that hotel, so one reservation never arrives twice. Going live: `shadow` on `v1` while `legacy` still works, then change `pms_protocol` to `v1` in both systems; going back is the same change in the other direction.
* No hotel works on the old routes today (test copies only). The old routes stay available until the owner says they are closed.

## 10. Open questions for the PMS side
1. Can the PMS post a charge to the folio of a guest with a tax-inclusive price, answering at once (section 6)? Which codes exist (revenue/transaction codes) and who maintains them per hotel?
2. Does your model give a `version` (or `updated_at` with a sequence) per reservation?
3. One reservation with several rooms: one event with all rooms is right for you? How is a single-room cancel, shorten or extend expressed?
4. Which statuses of a room exist in the PMS (to map with `dirty`/`clean`/`inspected`/`out_of_order`)?
5. Can the PMS call a webhook with a signature as in section 2, and does it keep an outbox with retries?
6. Credentials: where do you keep the secret per hotel, and who rotates it?

## 11. Other PMS: drivers and capabilities (Opera Cloud, Protel, Nazeel, Zaer, ...)
Every PMS has its own interface (REST, webhooks, polling, files, a middleware). Inside GRMS each one is a **driver** that turns what the PMS offers into the events and calls of this contract, and the other way round:
* `native` (the owner's PMS): speaks this contract; **partial coverage today, the rest is planned work** (see `pms-native-driver-notes.md`).
* `opera_cloud`: OHIP (direct, or through a middleware chosen later); `protel`, `nazeel`, `zaer`: written when their documentation and a test account are in hand.
* `simulator`: a fake PMS for the tests.

**Capabilities.** A driver declares what its PMS can do, per flow: `reservations_in` (push or poll), `stay_events_in`, `room_move_in`, `guest_in`, `housekeeping_out`, `housekeeping_states` (which of the four it distinguishes), `occupancy_out`, `maintenance_out`, `charges_out` (synchronous post / batch / none), `tax_inclusive_prices`, `void_charge`, `reconcile`. GRMS enables a flow for a hotel only if its driver has it, and shows the rest as "not available with this PMS".
Fallbacks when a flow is missing: no charge posting -> the charges wait in a review list and are exported (CSV) for the front desk; no push -> the driver polls every N seconds and creates the same events; no occupancy -> the flow stays off.

**Where the differences live.** Only in the driver and in the mapping tables of the hotel (rooms, item/revenue codes, room statuses, guest matching): codes of Opera transactions, Protel's ledger codes, tax rules, formats of dates and numbers, limits of the API. The rest of GRMS (reservations, orders, housekeeping) never knows which PMS it talks to.

**What every new PMS needs before its driver is written** (one sheet per PMS, filled with its vendor): deployment (cloud / on-premise: GRMS links cloud PMS only), authentication, how to read reservations and get notified, how to post a charge and the answer on refusal, how to set the housekeeping status, how rooms/guests/reservations are identified, rate limits, where the data is hosted (Saudi data residency), cost and approval needed, a sandbox.

**Conformance tests.** One suite (`tests/Contract/`) that every driver must pass against the simulator and against the sandbox of its PMS: duplicate events, out-of-order events, refused charge, repeated charge, timeout, a room that is not mapped, a guest that moved.

**Order of work (decided with the owner).** The neutral base (tables, event pipeline, driver interface, simulator, mapping, review screens) first; then the `native` driver with the owner's PMS; then `opera_cloud` if its documentation is available (what is left is the activation of the account / route); then `protel`; `nazeel` and `zaer` as their documentation arrives.

**Data residency (decided with the owner).** A PMS (or a middleware) whose data is hosted outside Saudi Arabia is not linked to a Saudi hotel: the data stays in Saudi Arabia. **Only cloud PMS for now**; on-premise PMS may be added later through an agent installed in the hotel if the need comes.
