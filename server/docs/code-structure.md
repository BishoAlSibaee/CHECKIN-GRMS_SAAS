# Where the code is

The API has one controller per job. A route file only says which controller and which method, and which token it needs (see authentication.md).

| Controller | Job | Routes in |
|---|---|---|
| `Reservations` | bookings of rooms and suites, clients, extending and closing a stay | `routes/reservations.php` |
| `ServiceOrders` | orders of the rooms (cleanup, laundry, room service, checkout, SOS, do not disturb), their lists | `routes/reservations.php` |
| `RoomControl` | state of a room (out of service, online, door, power, guest in/out), messages to rooms | `routes/reservations.php` |
| `HotelSettings` | settings of the hotel that go to every room (temperature, modes, welcome message, checkout time, logo) | `routes/reservations.php` |
| `GuestAuth` | the guest's login with mobile + code, a new code | `routes/reservations.php` |
| `Reports` | searches and history (reservations, door opens, orders by room / client / date) | `routes/reservations.php` |
| `Cards` | door cards through the cards assistant program | `routes/reservations.php` |
| `Buildings` | buildings, floors, rooms, suites, room types | `routes/roomsManagement.php` |
| `RoomTablets` | the tablet of a room: pairing, renewing, login | `routes/roomsManagement.php` |
| `RoomInstallation` | what is installed in a room (switches, sensors, lock...) | `routes/roomsManagement.php` |
| `ControlDevices` | the controllers of the smart devices: pairing, renewing, rooms, status | `routes/roomsManagement.php` |
| `DoorAccess` | opening the door lock (Tuya) and the record of door openings | `routes/roomsManagement.php` |
| `ProjectSettings` | the settings row of the hotel, the project password | `routes/roomsManagement.php` |
| `Facilitys`, `FacilityUsers`, `FacilityMenus`, `FacilityOrders` | facilities and parkings, their users, menus and meals, orders and invoices | `routes/facilitys.php` |
| `Users`, `Elevators` | staff accounts, elevators | `routes/users.php`, `routes/elevator.php` |

## Traits (`app/Http/Controllers/Concerns`)

The code that several controllers share has not become services yet. It sits in traits that a controller uses:

* `RoomStateInFirebase` writes the state of rooms to Firebase, `RoomMessaging` pushes and messages to the tablets and guests,
* `ReservationSupport` changes rooms and bookings in the database when a stay starts or ends, `ServiceOrderSupport` makes and notifies orders,
* `HotelSettingsStore` stores a setting in every room, `BuildingStructure` and `ControlDeviceFirebase` do the same for buildings and control devices,
* `FacilityOrderSupport` belongs to the facility orders.

The next step is to turn them into classes in `app/Services` (a controller then only checks the request and calls a service); that is done one method at a time, with a test of the behaviour first.

## Orders of a room, and the five addresses of a control device

`addCleanupOrderControlDevice1` ... `5` (and the same for laundry, checkout, cancel and do not disturb) are five addresses of **one** method each. They were five
copies of the same code; the addresses stay because the devices call them. The work of an order is done with the row of the room locked (`lockForUpdate` in a
transaction), so two requests for the same room at the same moment give one order and the second answer says that the order exists. Different rooms do not wait
for each other. The limit of requests is counted by token (authentication.md), so a hotel that sends twenty orders together is not refused.

## Tests that keep this in order

* `RouteProtectionTest` - every route is protected or on the list of open routes, and no route crashes when called without data.
* `Unit/ControllerNamesTest` - a class named in a controller or a trait is imported there (code moved between files cannot lose an import).
* `ServiceOrdersTest`, `ElevatorsTest`, `CardsTest` - behaviour of the parts that were found to be broken or fragile while this was done.
