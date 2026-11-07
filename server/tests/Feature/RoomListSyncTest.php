<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Serverdevice;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The '-' separated room lists (AddRoomId, roomsIds) are mirrored in pivot tables.
 */
class RoomListSyncTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private function makeBooking($hotel, $client, string $addRoomIds): Booking
    {
        return Tenant::runAs($hotel, function () use ($client, $addRoomIds) {
          $booking = new Booking();
          foreach ([
            'RoomNumber' => 101, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 1,
            'AddRoomNumber' => '0', 'AddRoomId' => $addRoomIds, 'StartDate' => '2026-12-01', 'Nights' => 1,
            'EndDate' => '2026-12-02', 'BuildingNo' => 1, 'Floor' => 1, 'ClientFirstName' => 'A', 'ClientLastName' => 'B',
            'IdType' => 'ID', 'IdNumber' => 'X1', 'Email' => '', 'Rating' => 0, 'password' => 'x',
          ] as $column => $value) {
            $booking->$column = $value;
          }
          $booking->save();
          return $booking;
        });
    }

    public function test_the_pivot_follows_the_room_list_of_a_booking()
    {
        $hotel = $this->makeHotel('alpha');
        $client = $this->makeClient($hotel, '0500000001');
        $a = $this->makeRoom($hotel, 101);
        $b = $this->makeRoom($hotel, 102);
        $c = $this->makeRoom($hotel, 103);

        $booking = $this->makeBooking($hotel, $client, $b->id.'-'.$c->id);
        $this->assertEquals([$b->id, $c->id], $booking->rooms()->orderBy('rooms.id')->pluck('rooms.id')->all());

        Tenant::runAs($hotel, function () use ($booking, $c) {
          $booking->AddRoomId = (string) $c->id;
          $booking->save();
        });
        $this->assertEquals([$c->id], $booking->rooms()->pluck('rooms.id')->all());
    }

    public function test_a_room_of_another_hotel_is_not_linked()
    {
        $alpha = $this->makeHotel('alpha');
        $beta = $this->makeHotel('beta');
        $client = $this->makeClient($alpha, '0500000001');
        $mine = $this->makeRoom($alpha, 102);
        $foreign = $this->makeRoom($beta, 102);

        $booking = $this->makeBooking($alpha, $client, $mine->id.'-'.$foreign->id);

        $this->assertEquals([$mine->id], $booking->rooms()->pluck('rooms.id')->all());
    }

    public function test_invalid_ids_are_ignored_and_all_means_no_rows()
    {
        $hotel = $this->makeHotel('alpha');
        $room = $this->makeRoom($hotel, 101);

        $device = Tenant::runAs($hotel, function () use ($room) {
          $device = new Serverdevice();
          $device->name = 'controller';
          $device->roomsIds = $room->id.'-999999-0-x';
          $device->status = 1;
          $device->token = 't';
          $device->save();
          return $device;
        });
        $this->assertEquals([$room->id], $device->rooms()->pluck('rooms.id')->all());

        Tenant::runAs($hotel, function () use ($device) {
          $device->roomsIds = 'all';
          $device->save();
        });
        $this->assertSame(0, $device->rooms()->count());
    }
}
