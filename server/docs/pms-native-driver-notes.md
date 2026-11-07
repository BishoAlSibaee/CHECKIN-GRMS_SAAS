# Native driver (the owner's PMS): notes

Not part of the neutral contract (`pms-contract.md`): history and quirks of the first link, for the two sessions that maintain it.

## Migration from the first integration (routes that exist today)
`setReservationApi`, `checkoutApi`, `setRoomAvailableApi` (one room per call, staff token) keep working during the move; the PMS switches to the events of this contract hotel by hotel, then the old routes are closed.
Known points of the old routes: the PMS sends `jobNumber = 201` (not an employee: GRMS now closes the orders without a name and writes a warning), and GRMS closes only the open orders of the room.


## Capabilities of the native driver today (answer of the PMS session, 2026-10-19)
Supported: reservation.created/updated/cancelled (also a single room), stay.checked_in/checked_out, stay.extended/shortened (also single room), guest.updated, room.blocked/unblocked (its `out_of_service`), housekeeping status in (its room-ready webhook).
Gaps (new work on the PMS side once the contract is approved): `room.moved` (no endpoint), `maintenance.requested` (no model), `room.occupancy_changed` (no consumer), tax-inclusive charges (its server computes tax from a net price at a flat rate), a version per reservation, per-hotel credentials (one global token and secret today), HMAC signing and an outbox with a dashboard (plain HTTP with `api_token` in the body today).
Its room statuses: `available | occupied | preparation | out_of_service` (no clean/inspected split: `preparation` = dirty, `available` = clean and inspected). Its item codes: a fixed `pos_categories` table (chart of accounts: 4030 restaurant, 4040 cafe, 4050 laundry, 4060 minibar), so the mapping layer of section 6 is needed there as well.
