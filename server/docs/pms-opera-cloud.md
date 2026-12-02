# Opera Cloud driver: sheet for the PMS contract (draft, 2026-11-16)

Status: **study only, nothing is built.** Source: the public specifications in `github.com/oracle/hospitality-api-docs` (release 26.3.0.0: `rsv`, `fof`, `hsk`, `int`, the streaming GraphQL schema) and the OHIP page of Oracle. No sandbox, no credentials, no Oracle answer yet. Items marked **[check]** were not verified and must be settled with a sandbox or with Oracle before the driver is written.

This is the "one sheet per PMS" that section 11 of `pms-contract.md` asks for.

## 1. Where it applies
* OHIP works with **OPERA Cloud only**. Oracle says new integrations are **not available** for OPERA 5 (on-premise or hosted) nor Suite 8. First question to every hotel: which product does it run?
* Fits the decision "cloud PMS only" (section 11 of the contract).
* **Data residency [check]:** in which region is the hotel's OPERA Cloud hosted? A hotel whose data is outside Saudi Arabia is not linked (decision of the owner).

## 2. Access and security
* Self-service through OHIP: register an application, get an application key, subscribe to the APIs and to the business events, OAuth 2.0 with credentials and endpoints **given by the hotel** (the hotel decides what each application can reach).
* A hotel is identified by its OPERA hotel code (`hotelId`) = our `hotel.pms_id`.
* Test: a shared sandbox with the APIs only (no OPERA screens, no OXI/OWS); the partner pays per API call. A dedicated lab with screens is bought separately.
* Per hotel GRMS keeps: gateway URL, client id/secret, application key, hotel code, and for the event queue the external system code + consumer code (created by the hotel in OPERA: Toolbox > External Database). Secrets stay encrypted, as for the other drivers.
* The OPN subscription of the company (expired, to renew) is **not shown to be a condition** for this; see section 9, question 1.

## 3. How events reach us (the difference from the native PMS)
Opera does **not** call a webhook of ours for reservations and stays (the only outbound webhook in the repository, `notification.json`, is content/rates for distribution partners). Three ways to get changes:

| way | what it is | use |
|---|---|---|
| **Streaming API** (GraphQL subscription `newEvent`, schema in `graphql/streaming`) | GRMS opens a long connection and Opera pushes events at once. Inputs: `hotelCode`, `chainCode`, `offset`, `delta`. Each event: `moduleName`, `eventName`, `primaryKey`, `hotelId`, `timestamp`, `detail` (new/old value per field), `uniqueEventId`, `offset` | **main source** (when licensed **[check]**) |
| **Business events queue** (`GET /int/v1/externalSystem/{code}/hotels/{hotelId}/businessEvents`, max 20 per call) | GRMS fetches (dequeues) the messages | fallback when streaming is not available or after a long outage |
| **Reconciliation** (search of reservations + rooms, section 7 of the contract) | compare, then repair | every night, and on demand from the dashboard |

**How events are subscribed (OHIP user guide, "Working with Events in the Developer Portal"):**
* In the Developer Portal, application > **Events** tab: build an **event template** (category such as Reservation, event such as Check In, optional **filters** = data elements whose change triggers a notification, max 50 per event subscription, and optional **conditions** with operators like =, IN, LIKE, BETWEEN joined by AND/OR). The list of events and data elements is in the OPERA Cloud User Guide, "Configuring Business Events" (this answers the missing event names: read it).
* **Subscribed** tab: pick an OPERA environment, which must be **enabled for streaming** (or have polling configured). The **customer chooses which hotels** consume the events; the subscription stays **Pending Approval** until the hotel approves. Events missing in the hotel's OPERA release are skipped with a warning.
* To forward events to an external integration a **Publisher** must be configured in OPERA Cloud; without it the application receives streamed events but cannot forward them.
* Per-environment connection status in the portal: green connected, amber no connection for 30 min, red for 1 h (email alert every hour while red). Partner sandboxes support streaming; alerts there are opt-in. Subscriptions created now include disaster recovery automatically; older ones must be recreated.
* Consequence: GRMS must keep the stream connected (a gap over 1 h alarms the hotel) and reconcile after any gap.

Flow of the driver: an event gives the **key** of the reservation (or room) -> the driver reads the **whole** reservation (`GET /rsv/v1/hotels/{hotelId}/reservations/{id}`) -> builds our event with the whole state (section 4 of the contract) -> the usual pipeline. So the driver needs:
* a **long-running process** (reconnect with backoff, resume from the last `offset`, de-duplication by `uniqueEventId`), watched by the dashboard;
* `version`: Opera gives none that we know of; the driver keeps a counter per reservation/room (the contract allows it, section 4).
* The search of reservations has **no "changed since" filter**: changes are never found by polling the search; only events and the reconciliation find them.
* Cost: calls are paid; the stream is cheaper than a short poll.

## 4. Opera -> GRMS (what the driver reads)
| contract event | Opera source | note |
|---|---|---|
| `reservation.created/updated/cancelled` | `rsv`: `GET .../reservations/{id}` after an event; `POST .../reservations/searches` for snapshots and reconciliation | statuses in section 6 |
| `stay.checked_in` / `stay.checked_out` | reservation status becomes `InHouse` / `CheckedOut` (event + read of the reservation) | `fof` has `POST .../reservations/{id}/checkIns` (an action **in** Opera: GRMS never calls it, the PMS owns the reservations); no separate check-out call found |
| `room.moved` | `fof`: `PUT .../reservations/{id}/rooms/{roomId}/roomMoves`; history `GET .../roomMoveHistory` | event name **[check]** |
| `stay.extended/shortened` | change of the departure date in the reservation read | derived by the driver |
| `guest.updated` | `crm`: `GET /crm/v1/guests/{guestId}` (profile: names, address, phones, preferences), `GET /crm/v1/profiles` (search); the reservation read gives the profile id | the profile event name **[check]**; GRMS reads the profile only for the fields the contract defines (privacy: no more than needed) |
| `room.blocked/unblocked` | `hsk`: `GET .../rooms/outOfOrderRooms`, `outOfServiceRooms`; room status `OutOfOrder`/`OutOfService` | |
| snapshot of rooms (first synchronisation, `pms_room_map`) | `fof`: `GET .../rooms` (filter by housekeeping status) | |
| suites | no field "suite" seen in what was read | **[check]**: how Opera models a suite (pseudo/component rooms, `suiteWith`); the contract's `suite` marker needs a rule per hotel |

## 5. GRMS -> Opera
| contract | Opera call | note |
|---|---|---|
| `room.housekeeping_status_changed` | `PUT /hsk/v1/hotels/{hotelId}/rooms/status` | status list: `Clean`, `Dirty`, `Pickup`, `Inspected`, `OutOfOrder`, `OutOfService` -> our four map one to one (`dirty`->`Dirty`, `clean`->`Clean`, `inspected`->`Inspected`, `out_of_order`->`OutOfOrder`) |
| `out_of_order` | maybe `POST .../rooms/outOfOrderRooms` (dates, return status) | **[check]** whether the status call accepts `OutOfOrder` alone |
| `maintenance.requested` | `POST /hsk/v1/hotels/{hotelId}/rooms/maintenanceCodes/{code}` | needs a table: our request type (hardware/software...) -> Opera maintenance code, per hotel |
| `room.occupancy_changed` | none found | flow stays off unless Opera has a field **[check]** |
| charges (`/charges`) | `csh`: `POST /csh/v1/hotels/{hotelId}/reservations/{reservationId}/charges` ("Post charge to a folio window"); pre-check `POST .../check/{checkNumber}/charges`; read `GET .../reservations/{id}/charges`, `.../folios` | needs a table per hotel: our charge type -> Opera **transaction code** (`GET /csh/v1/hotels/{hotelId}/transactionCodes`). The target is a reservation (and folio window), so the driver needs the PMS reservation id of the stay. Reversal/void: `PUT .../transactions/{transactionId}/charges` or `voidfolios`: **[check]** which one fits a cancelled charge |

## 6. Mapping tables (proposed, to confirm)
Reservation status (Opera `pMS_ResStatusType`): `Reserved`, `DueIn`, `Walkin` -> `confirmed`; `Requested`, `Waitlisted` -> `pending` (or not delivered: **decide**); `Cancelled` -> `cancelled`; `NoShow` -> `no_show`; `InHouse`, `DueOut`, `PendingCheckout` -> `confirmed` + `stay.checked_in`; `CheckedOut` -> `stay.checked_out`.
Rooms: Opera `roomId` (string) = `room.code`; `pms_room_map` keeps code <-> number (no stripping of letters).
Dates and money: the driver converts to the formats of the contract (dates, offsets, minor units).

## 7. Capabilities the driver would declare (section 11)
`reservations_in`: stream (main) + queue (fallback) + reconcile; `stay_events_in`: yes; `room_move_in`: yes; `guest_in`: yes (`crm`); `housekeeping_out`: yes; `housekeeping_states`: all four; `maintenance_out`: yes with a code table; `occupancy_out`: no; `charges_out`: yes with a transaction-code table per hotel; `reconcile`: yes (search + rooms).

## 8. Tests
The conformance suite in `tests/Contract/` against the simulator first; then the same suite against the sandbox: duplicate events, events out of order, a reconnection with a resumed offset, a room not mapped, a guest that moved.

## 9. Questions before any code
**To Oracle** (`hospitality_apis_ww_grp@oracle.com`, the contact of the repository):
1. Does registering an application and subscribing to the OHIP APIs and business events need a given OPN level? Is Level 0 enough? What does a renewal change?
2. Is the **Streaming API** available to every integration partner, with which license, and which `eventName` values exist for check-in, check-out, room move, reservation change, housekeeping status change?
3. In which region is the OPERA Cloud of Saudi hotels hosted?
4. Do we need a Marketplace listing (paid or not) to work with a hotel that gives us its credentials, or is a direct agreement with the hotel enough? Is there a review before the first live hotel?
5. Rate limits and price per call.

Question 2 is partly answered by the portal guide (streaming is a portal subscription, event list in the OPERA Cloud User Guide); what remains is the licence/cost of streaming and the exact `eventName` strings seen on the wire.

**To the hotel:** which OPERA product and release; is the environment enabled for streaming; will it configure a Publisher and approve our subscription; who administers OHIP; will it create the credentials, the external system and the consumer code; a sandbox/test property?

**Technical, in the sandbox:** does `PUT rooms/status` accept `OutOfOrder`; how suites appear; which events exist; the shape of a reservation read (rooms, guest, dates with time zone); whether the room of a reservation is empty before check-in.

## 10. Order of work
1. Renew OPN (Level 0 is likely enough; verify with question 1 first if the cost differs).
2. Send the questions above.
3. ~~Read `csh.json` and `crm.json`~~ done 2026-11-16 (section 4/5 updated; charges need the transaction-code table, guests come from `crm`).
4. With a sandbox: confirm the **[check]** items, then write the driver (`opera_cloud`) behind the neutral base, tests first.
