<?php

namespace App\Models;

use App\Facades\Firebase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\Concerns\SyncsRoomList;
use App\Support\Tenant;
use Laravel\Sanctum\HasApiTokens;

class Booking extends Model
{
    use HasFactory, SyncsRoomList, BelongsToHotel, HasApiTokens;
    protected $roomListColumn = 'AddRoomId';
    public $table = 'bookings';
    // the hash of the code the guest got by SMS is never sent to an app
    protected $hidden = ['password'];

    public function rooms() {
      return $this->belongsToMany(Room::class, 'booking_rooms', 'booking_id', 'room_id');
    }

    // when the stay ends: the end date at the checkout time of the hotel, in the time zone of the hotel
    public function endsAt(): Carbon
    {
        $hotel = Tenant::hotel();
        $time = optional(Projectsvariable::first())->CheckoutTime ?: '14:00:00';
        $zone = ($hotel && $hotel->timezone) ? $hotel->timezone : config('app.timezone');
        return Carbon::parse(substr((string) $this->EndDate, 0, 10).' '.trim($time), $zone);
    }

    // a reservation made for a later day: it has a code and shows its data to the guest, but the room is not occupied and nothing is controlled yet
    const CLOSED = 0;
    const ACTIVE = 1;
    const UPCOMING = 2;

    // the moment an upcoming reservation becomes active: the start date at the check-in time of the hotel, in the time zone of the hotel
    public function activatesAt(): Carbon
    {
        $hotel = Tenant::hotel();
        $time = optional(Projectsvariable::first())->CheckinTime ?: '15:00:00';
        $zone = ($hotel && $hotel->timezone) ? $hotel->timezone : config('app.timezone');
        return Carbon::parse(substr((string) $this->StartDate, 0, 10).' '.trim($time), $zone);
    }

    public function isUpcoming(): bool
    {
        return (int) $this->Status === self::UPCOMING && $this->endsAt()->isFuture();
    }

    public function startsAt(): Carbon
    {
        $hotel = Tenant::hotel();
        $zone = ($hotel && $hotel->timezone) ? $hotel->timezone : config('app.timezone');
        return Carbon::parse(substr((string) $this->StartDate, 0, 10).' 00:00:00', $zone);
    }

    // the stay is on: not checked out and its end (as extended so far) has not come
    public function isActive(): bool
    {
        return (int) $this->Status === 1 && $this->endsAt()->isFuture();
    }

    // the guest can log in from the day the stay starts
    public function hasStarted(): bool
    {
        return $this->startsAt()->isPast();
    }

    // another room takes the place of one of the rooms of the booking: the main room (RoomNumber) or one of the others (the lists AddRoomNumber / AddRoomId joined by "-")
    public function replaceRoom(Room $from, Room $to): void
    {
        if ((int) $this->RoomNumber === (int) $from->RoomNumber) {
          $this->RoomNumber = $to->RoomNumber;
          $this->BuildingNo = $to->Building;
          $this->Floor = $to->Floor;
          return;
        }
        $numbers = array_map(function ($n) use ($from, $to) { return (int) $n === (int) $from->RoomNumber ? $to->RoomNumber : $n; }, explode('-', (string) $this->AddRoomNumber));
        $ids = array_map(function ($i) use ($from, $to) { return (int) $i === (int) $from->id ? $to->id : $i; }, explode('-', (string) $this->AddRoomId));
        $this->AddRoomNumber = implode('-', $numbers);
        $this->AddRoomId = implode('-', $ids);
    }

    // a booking of a whole suite (RoomNumber is the number of the suite, not of a room)
    public function isSuiteStay(): bool
    {
        return (int) $this->RoomOrSuite === 2;
    }

    public function suite(): ?Suite
    {
        return $this->isSuiteStay() ? Suite::where('SuiteNumber', $this->RoomNumber)->first() : null;
    }

    // the booking is a whole-suite booking of this suite
    public function setSuite(Suite $suite): void
    {
        $this->RoomOrSuite = 2;
        $this->RoomNumber = $suite->SuiteNumber;
        $this->MultiRooms = 0;
        $this->AddRoomNumber = '';
        $this->AddRoomId = '0';
        $this->BuildingNo = $suite->Building;
        $this->Floor = $suite->Floor;
    }

    // the rooms of the reservation as it was made: the main room and the others (an upcoming reservation does not occupy them yet)
    public function intendedRooms()
    {
        if ($this->isSuiteStay()) {
          $suite = $this->suite();
          return $suite === null ? collect() : Room::where('SuiteId', $suite->id)->orderBy('RoomNumber')->get();
        }
        $rooms = collect();
        $main = Room::where('RoomNumber', $this->RoomNumber)->first();
        if ($main != null) {
          $rooms->push($main);
        }
        $ids = static::parseRoomIds($this->AddRoomId);
        if (count($ids) > 0) {
          foreach (Room::whereIn('id', $ids)->get() as $room) {
            $rooms->push($room);
          }
        }
        return $rooms->values();
    }

    // the booking names these rooms, in this order (the first is the main room)
    public function setRooms(array $rooms): void
    {
        $first = $rooms[0];
        $others = array_slice($rooms, 1);
        $building = Building::find($first->building_id);
        $floor = Floor::find($first->floor_id);
        $this->RoomNumber = $first->RoomNumber;
        $this->MultiRooms = count($others) > 0 ? 1 : 0;
        $this->AddRoomNumber = count($others) > 0 ? implode('-', array_map(function ($x) { return $x->RoomNumber; }, $others)) : '';
        $this->AddRoomId = count($others) > 0 ? implode('-', array_map(function ($x) { return $x->id; }, $others)) : '0';
        $this->BuildingNo = $building ? $building->buildingNo : $this->BuildingNo;
        $this->Floor = $floor ? $floor->floorNumber : $this->Floor;
    }

    // the numbers of all the rooms of the reservation (the main room and the others)
    public function roomNumbers(): array
    {
        if ($this->isSuiteStay()) {
          // a suite stay holds the rooms of the suite: a booking of one of them in the same days is a conflict, and the other way round
          return $this->intendedRooms()->pluck('RoomNumber')->map(function ($n) { return (int) $n; })->all();
        }
        $numbers = [(int) $this->RoomNumber];
        foreach (explode('-', (string) $this->AddRoomNumber) as $n) {
          if (ctype_digit(trim($n)) && (int) $n > 0) {
            $numbers[] = (int) $n;
          }
        }
        return array_values(array_unique($numbers));
    }

    // the room has no stay or waiting reservation in these days (a stay that ends on the day another starts does not block it)
    public static function roomFreeBetween(int $roomNumber, $start, $end, ?int $exceptId = null): bool
    {
        $s = Carbon::parse(substr((string) $start, 0, 10));
        $e = Carbon::parse(substr((string) $end, 0, 10));
        foreach (static::whereIn('Status', [self::ACTIVE, self::UPCOMING])->get() as $b) {
          if (($exceptId !== null && (int) $b->id === $exceptId) || !in_array($roomNumber, $b->roomNumbers(), true)) {
            continue;
          }
          $bs = Carbon::parse(substr((string) $b->StartDate, 0, 10));
          $be = Carbon::parse(substr((string) $b->EndDate, 0, 10));
          if ($s->lt($be) && $bs->lt($e)) {
            return false;
          }
        }
        return true;
    }

    public function roomIds(): array
    {
        return Room::where('ReservationNumber', $this->id)->pluck('id')->map(function ($id) { return (int) $id; })->all();
    }

    public function allowsRoom(int $roomId): bool
    {
        return in_array($roomId, $this->roomIds(), true);
    }

    public function allowsRoomNumber(int $roomNumber): bool
    {
        return Room::where('ReservationNumber', $this->id)->where('RoomNumber', $roomNumber)->exists();
    }

    // the id of a door lock (Tuya device) of one of the rooms of the stay
    public function allowsLock(string $lockId): bool
    {
        if ($lockId === '') {
          return false;
        }
        return Room::where('ReservationNumber', $this->id)->where('LockName', $lockId)->exists() || in_array($lockId, $this->parkingBarrierIds(), true);
    }

    // the barriers of the parkings of the hotel: every guest may open them (their ids are in the database of the devices, Parking<n>/B<b>Parking<n>Barrier<i>/id)
    private function parkingBarrierIds(): array
    {
        $hotel = Tenant::hotel();
        if ($hotel === null || !Firebase::configured()) {
          return [];
        }
        return Cache::remember('parking-barriers:'.$hotel->id, 300, function () use ($hotel) {
          $response = Firebase::get(Firebase::url().'/'.$hotel->firebase_prefix.'/DevicesData.json', ['orderBy' => '"$key"', 'startAt' => '"Parking"', 'endAt' => '"Parking~"']);
          $ids = [];
          foreach ($response->successful() ? (array) $response->json() : [] as $parking) {
            foreach ((array) $parking as $barrier) {
              if (is_array($barrier) && isset($barrier['id']) && $barrier['id'] !== '') {
                $ids[] = (string) $barrier['id'];
              }
            }
          }
          return $ids;
        });
    }
}
