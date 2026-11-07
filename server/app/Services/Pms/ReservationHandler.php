<?php

namespace App\Services\Pms;

use App\Http\Controllers\StayActions;
use App\Http\Controllers\StayMoves;
use App\Jobs\SendGuestOtp;
use App\Jobs\SendGuestSms;
use App\Models\Booking;
use App\Models\Client;
use App\Models\PmsRoomMap;
use App\Models\PmsSuiteMap;
use App\Models\Projectsvariable;
use App\Models\Room;
use App\Models\Suite;
use App\Support\PhoneNumber;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * The reservations of the PMS (docs/pms-contract.md, section 5): created, updated, cancelled, and the data of the guest.
 * A reservation is saved as upcoming: it has its code (sent when the guest app is on) and it becomes active at the check-in time or at stay.checked_in.
 */
class ReservationHandler implements PmsEventHandler
{
    const STATUSES = ['confirmed', 'pending', 'cancelled', 'no_show'];
    const ID_TYPES = ['id', 'passport', 'residence_permit', 'other'];

    public function types(): array
    {
        return ['reservation.created', 'reservation.updated', 'reservation.cancelled', 'guest.updated'];
    }

    // the guests of the first synchronisation are in the house already: no code is sent to them unless it was asked
    private $silent = false;

    public function apply(array $event): array
    {
        $this->silent = !empty($event['data']['sync']) && !empty($event['data']['in_house']) && empty($event['data']['send_codes']);
        switch ($event['type']) {
          case 'reservation.cancelled':
            return $this->cancel((string) $event['data']['reservation']['id'], $event['data']['rooms'] ?? null);
          case 'guest.updated':
            return $this->guestUpdated($event['data']['guest']);
          default:
            return $this->save($event['data']['reservation']);
        }
    }

    // ------------------------------------------------------------------ created / updated

    private function save(array $r): array
    {
        $validator = Validator::make($r, [
          'id' => 'required',
          'status' => 'required|in:'.implode(',', self::STATUSES),
          'check_in_date' => 'required|date',
          'check_out_date' => 'required|date|after:check_in_date',
          'primary_guest.id' => 'required',
          'primary_guest.first_name' => 'required|string|max:50',
          'primary_guest.last_name' => 'required|string|max:50',
          'primary_guest.mobile' => 'required|string|max:50',
          'primary_guest.id_type' => 'nullable|in:'.implode(',', self::ID_TYPES),
          'rooms' => 'required|array|min:1',
          'rooms.*.room.code' => 'required',
        ]);
        if ($validator->fails()) {
          return $this->no('invalid_value');
        }

        // a reservation that the PMS cancelled (or the guest never came) is a cancellation
        if (in_array($r['status'], ['cancelled', 'no_show'], true)) {
          return $this->cancel($r['id'], null);
        }

        $rooms = [];
        foreach ($r['rooms'] as $item) {
          $room = PmsRoomMap::roomFor((string) $item['room']['code']);
          if ($room === null) {
            return $this->no('unknown_room');
          }
          $rooms[$room->id] = $room;
        }
        $rooms = array_values($rooms);

        // a whole-suite booking carries the suite (docs/pms-contract.md, section 5): its rooms are exactly the rooms of the suite
        $suite = null;
        if (isset($r['suite']) && is_array($r['suite'])) {
          $suite = PmsSuiteMap::suiteFor((string) ($r['suite']['id'] ?? ''));
          if ($suite === null) {
            return $this->no('unknown_suite');
          }
          $members = Room::where('SuiteId', $suite->id)->pluck('id')->map(function ($id) { return (int) $id; })->all();
          $listed = array_map(function ($room) { return (int) $room->id; }, $rooms);
          sort($members);
          sort($listed);
          if ($listed !== $members) {
            // the rooms of the suite and more: a suite goes alone; the rooms are not all those of the suite (or are others): they do not match
            return count(array_diff($members, $listed)) === 0 ? $this->no('suite_must_be_alone') : $this->no('suite_mismatch');
          }
        }

        $booking = $this->find((string) $r['id']);
        if ($booking !== null && (int) $booking->Status === Booking::CLOSED) {
          return ['status' => 'accepted'];   // a stay that is over is not changed
        }
        // the rooms must be free in these days (the stay of this reservation itself does not count)
        if ($booking === null || (int) $booking->Status === Booking::UPCOMING) {
          foreach ($rooms as $room) {
            if (!Booking::roomFreeBetween((int) $room->RoomNumber, $r['check_in_date'], $r['check_out_date'], $booking ? (int) $booking->id : null)) {
              return $this->no('room_not_free');
            }
          }
        }

        $client = $this->client($r['primary_guest']);
        if ($booking === null) {
          $this->create($r, $rooms, $client, $suite);
        } else {
          $moved = $this->update($booking, $r, $rooms, $client, $suite);
          if ($moved !== null) {
            return $moved;
          }
        }
        return ['status' => 'accepted'];
    }

    private function create(array $r, array $rooms, Client $client, ?Suite $suite = null): void
    {
        $guest = $r['primary_guest'];
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $guestApp = (int) optional(Projectsvariable::first())->GuestApp === 1;

        $b = new Booking();
        $b->source = 'pms';
        $b->external_id = (string) $r['id'];
        $b->external_guest_id = (string) $guest['id'];
        $b->confirmation_code = isset($r['confirmation_code']) ? substr((string) $r['confirmation_code'], 0, 40) : null;
        $b->Status = Booking::UPCOMING;
        $b->ClientId = $client->id;
        $b->RoomOrSuite = 1;
        $b->Hotel = Tenant::id();
        $b->BuildingNo = 0;
        $b->Floor = 0;
        if ($suite !== null) {
          $b->setSuite($suite);
        } else {
          $b->setRooms($rooms);
        }
        $b->Rating = 0;
        $b->GuestControl = $guestApp ? 1 : 0;
        $b->password = password_hash($code, PASSWORD_DEFAULT);
        $this->fill($b, $r, $client);
        $b->save();

        // the code goes out when the reservation is made, as for a reservation made at the reception for a later day
        if ($guestApp && !$this->silent) {
          SendGuestSms::dispatch((string) $b->MobileNumber, $code)->afterCommit();
          SendGuestOtp::dispatch($code, (string) $b->MobileNumber)->afterCommit();
        }
    }

    // returns an answer when the update is refused (a move of a stay that is on), null when it was applied
    private function update(Booking $b, array $r, array $rooms, Client $client, ?Suite $suite = null): ?array
    {
        $this->fill($b, $r, $client, (int) $b->Status === Booking::UPCOMING);
        $b->external_guest_id = (string) $r['primary_guest']['id'];
        $b->ClientId = $client->id;
        if ((int) $b->Status === Booking::UPCOMING) {
          if ($suite !== null) {
            $b->setSuite($suite);
          } else {
            $b->RoomOrSuite = 1;
            $b->setRooms($rooms);
          }
        } elseif ($this->movesAStay($b, $rooms, $suite)) {
          // a stay that is on goes to other rooms or to another suite (or leaves a suite): the PMS sent the final state of the stay in one event
          $b->save();
          return app(StayMoves::class)->moveWholeStay($b, $rooms, $suite);
        }
        // the rooms of an ordinary stay that is on change only with room.moved
        $b->save();
        return null;
    }

    // the new state of a stay that is on puts it in other rooms, and a suite is on one side of it (an ordinary move of rooms is a room.moved)
    private function movesAStay(Booking $b, array $rooms, ?Suite $suite): bool
    {
        $now = $b->intendedRooms()->pluck('id')->map(function ($id) { return (int) $id; })->all();
        $new = array_map(function ($room) { return (int) $room->id; }, $rooms);
        sort($now);
        sort($new);
        if ($now === $new && $b->isSuiteStay() === ($suite !== null)) {
          return false;
        }
        return $b->isSuiteStay() || $suite !== null;
    }

    // the dates and the data of the guest (the start date of a stay that is on does not move)
    private function fill(Booking $b, array $r, Client $client, bool $withStart = true): void
    {
        $guest = $r['primary_guest'];
        if ($withStart) {
          $b->StartDate = substr($r['check_in_date'], 0, 10);
        }
        $b->EndDate = substr($r['check_out_date'], 0, 10);
        $b->Nights = max(1, Carbon::parse(substr($b->StartDate, 0, 10))->diffInDays(Carbon::parse($b->EndDate)));
        $b->ClientFirstName = $guest['first_name'];
        $b->ClientLastName = $guest['last_name'];
        $b->IdType = $this->idType($guest['id_type'] ?? null);
        $b->IdNumber = substr((string) ($guest['id_number'] ?? ''), 0, 20);
        $b->MobileNumber = PhoneNumber::local($guest['mobile']);
        $b->Email = (string) ($guest['email'] ?? '');
    }

    // ------------------------------------------------------------------ cancelled

    // the whole reservation, or only the rooms that are listed (a cancellation of one room of several)
    private function cancel(string $reservationId, ?array $rooms): array
    {
        $booking = $this->find($reservationId);
        if ($booking === null || (int) $booking->Status === Booking::CLOSED) {
          return ['status' => 'accepted'];   // nothing to cancel (the version is kept all the same)
        }

        $cancelled = $this->roomsOf($booking, $rooms);
        if ($cancelled === false) {
          return $this->no('unknown_room');
        }
        $all = $booking->intendedRooms()->all();
        if ($cancelled !== null && count($cancelled) == 0) {
          return $this->no('room_mismatch');
        }
        $partial = $cancelled !== null && count($cancelled) < count($all);
        if ($partial && $booking->isSuiteStay()) {
          return $this->no('suite_partial_cancel');
        }

        if ((int) $booking->Status === Booking::UPCOMING) {
          if (!$partial) {
            $booking->Status = Booking::CLOSED;
          } else {
            $booking->setRooms($this->without($all, $cancelled));
          }
          $booking->save();
          return ['status' => 'accepted'];
        }

        // a stay that is on: the rooms that go out are freed (dirty, a cleanup order)
        $ids = $partial ? array_map(function ($room) { return (int) $room->id; }, $cancelled) : null;
        $result = app(StayActions::class)->checkout($booking, $ids);
        if ($result['result'] !== 'success') {
          return $this->no('checkout_failed');
        }
        if ($partial) {
          $booking->setRooms($this->without($all, $cancelled));
          $booking->save();
        }
        return ['status' => 'accepted'];
    }

    // the rooms of the booking that the event lists: null when it lists none (the whole reservation), false when a code is not known
    private function roomsOf(Booking $booking, ?array $listed)
    {
        if ($listed === null || count($listed) == 0) {
          return null;
        }
        $mine = $booking->intendedRooms()->keyBy('id');
        $found = [];
        foreach ($listed as $item) {
          $room = PmsRoomMap::roomFor((string) ($item['room']['code'] ?? ''));
          if ($room === null) {
            return false;
          }
          if ($mine->has($room->id)) {
            $found[$room->id] = $mine->get($room->id);
          }
        }
        return array_values($found);
    }

    private function without(array $rooms, array $removed): array
    {
        $ids = array_map(function ($room) { return (int) $room->id; }, $removed);
        return array_values(array_filter($rooms, function ($room) use ($ids) { return !in_array((int) $room->id, $ids, true); }));
    }

    // ------------------------------------------------------------------ the guest

    private function guestUpdated(array $guest): array
    {
        $validator = Validator::make($guest, ['id' => 'required', 'first_name' => 'required|string|max:50', 'last_name' => 'required|string|max:50', 'mobile' => 'required|string|max:50']);
        if ($validator->fails()) {
          return $this->no('invalid_value');
        }
        foreach (Booking::where('external_guest_id', (string) $guest['id'])->whereIn('Status', [Booking::ACTIVE, Booking::UPCOMING])->get() as $b) {
          $client = $this->client($guest);
          $b->ClientId = $client->id;
          $b->ClientFirstName = $guest['first_name'];
          $b->ClientLastName = $guest['last_name'];
          $b->MobileNumber = PhoneNumber::local($guest['mobile']);
          if (array_key_exists('email', $guest)) {
            $b->Email = (string) $guest['email'];
          }
          $b->save();
        }
        return ['status' => 'accepted'];
    }

    // ------------------------------------------------------------------ helpers

    private function find(string $externalId): ?Booking
    {
        return Booking::where('source', 'pms')->where('external_id', $externalId)->first();
    }

    // the client of the guest, found by his mobile (the way the reception finds a client) or made
    private function client(array $guest): Client
    {
        $mobile = PhoneNumber::local($guest['mobile']);
        $client = Client::where('Mobile', $mobile)->first();
        if ($client === null) {
          $client = new Client();
          $client->Mobile = $mobile;
        }
        $client->FirstName = $guest['first_name'];
        $client->LastName = $guest['last_name'];
        $client->Email = (string) ($guest['email'] ?? '');
        $client->IdType = $this->idType($guest['id_type'] ?? null);
        $client->IdNumber = substr((string) ($guest['id_number'] ?? ''), 0, 20);
        $client->Hotel = Tenant::id();
        $client->save();
        return $client;
    }

    // the clients and the bookings of GRMS know two kinds of id
    private function idType(?string $type): string
    {
        return $type === 'passport' ? 'PASSPORT' : 'ID';
    }

    private function no(string $reason): array
    {
        return ['status' => 'rejected', 'reason' => $reason];
    }
}
