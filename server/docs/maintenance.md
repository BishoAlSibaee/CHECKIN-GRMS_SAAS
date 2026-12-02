# Maintenance requests (hotel -> the maintenance team of the platform)

A hotel employee reports a fault; the installers (the maintenance team, the "Installer app") follow it through its states. Decided with the owner (2026-11-09).
Built in the backend (this document); the reception screen and the installer app screen come next (see "Not done yet").

## Rules
* Who makes a request: Reception, Admin, or the department Installer of the hotel. Fields: `category` (`hardware` | `software`), `description`, `priority` (`normal` | `urgent`, default `normal`), `room_number` (optional: a fault can be of the whole hotel), up to 3 photos (jpg, png, webp, 5 MB each).
* States: `under_study` (the first one) -> `assigned` (the name of the technician is required) -> `in_progress` -> `needs_parts` -> `done`; also `cancelled` and `reopened`. The team may move an open request to any other open state or to `done`/`cancelled`; a `done` request can only become `reopened`; a `cancelled` one is final.
* The hotel employee (Reception/Admin) **can only cancel** a request, while it is open. He cannot change any other state, but he **sees** the state and the whole history of the requests of his hotel (read only).
* The team: the department `Installer` of the hotel (the hotel's own, or the shadow employee of a platform installer who entered the hotel), Admin, and the platform installers through their own session.
* Every change is written in `maintenance_request_events` with the time, who (name and `hotel_user` | `installer`), the old and the new value and an optional note: creation, state, technician, priority, note, photo.
* A new request pushes the department Installer staff of that hotel who are logged in on a phone (`ServiceNotifier::announce`). The request is kept even when the push fails.

## API
Hotel employee (token of the hotel, `X-Hotel`), prefix `/api/maintenance`:
| Route | Who | What |
|---|---|---|
| `POST /create` | Reception, Admin, Installer | `category`, `description`, `priority?`, `room_number?` |
| `GET /list?status=` | the same | `open` (default: the ones still handled) \| `all` \| one state; 200 at most, newest first |
| `GET /show/{id}` | the same | the request with its `history` and the ids of its `photos` |
| `POST /cancel` | Reception, Admin | `id`, `note?` (open requests only) |
| `POST /update` | Admin, Installer | `id` and any of `status`, `technician`, `priority`, `note` |
| `POST /photo` | Reception, Admin, Installer | `id`, `photo` (file) |
| `GET /photo/{id}` | the same | the picture |

Platform installer (session of the installer, no hotel in the request), prefix `/api/installer`:
| Route | What |
|---|---|
| `GET /maintenance?status=&hotel_id=` | the requests of **all the hotels he may enter**, with `hotel_name` (300 at most) |
| `GET /maintenance/{hotel}/{id}` | one request with its history |
| `POST /maintenance/{hotel}/{id}` | `status`, `technician`, `priority`, `note` |
| `GET /maintenance/{hotel}/photo/{id}` | a picture (`id` is the id of the picture) |

A hotel he may not enter answers 403; a request of another hotel answers 404.

## Tables
`maintenance_requests`, `maintenance_request_events`, `maintenance_request_photos` (all with `hotel_id`, so a hotel never sees the rows of another). Pictures are on the private disk (`storage/app/maintenance/<hotel>/<request>/`), only served through the routes above.

## Not done yet
* The reception screen (send, follow, cancel) in `GRMS Front`; the screen and the alert in the installer app (Android); the owner's decision on the mapping with the contract event `maintenance.requested` (the PMS has no model for it).
* The push reaches installers who entered the hotel and have a phone in the staff list of the hotel; a platform installer who has not entered the hotel gets no push yet (the installer app will poll the list, or a push topic will be added).
