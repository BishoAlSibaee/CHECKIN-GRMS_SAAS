<?php

namespace Tests\Feature;

use App\Jobs\SendGuestSms;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Reception makes a reservation for a later day: it waits for its day, the room is not occupied.
 */
class UpcomingReservationTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
        foreach ([101, 102, 103] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        Carbon::setTestNow(Carbon::parse('2026-10-20 09:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reserve(int $number, string $start, int $nights = 2, array $extra = [])
    {
        $client = $this->makeClient($this->hotel, '0500000001');
        return $this->postJson('/api/reservations/addRoomReservation', array_merge([
          'room_id' => $this->rooms[$number]->id, 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => '0500000001', 'id_type' => 'ID', 'id_number' => '123',
          'start_date' => $start, 'nights' => $nights, 'multi_rooms' => 0, 'add_rooms_ids' => 0, 'client_id' => $client->id, 'guest_control' => 1, 'my_token' => 'RECEPTION',
        ], $extra), ['X-Hotel' => 'alpha']);
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    public function test_a_reservation_for_a_later_day_is_saved_as_upcoming_and_the_room_is_not_occupied()
    {
        Queue::fake();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);

        $answer = $this->reserve(101, '2026-10-24')->assertJsonPath('result', 'success')->assertJsonPath('stage', 'upcoming');

        $booking = DB::table('bookings')->where('id', $answer->json('reservation.id'))->first();
        $this->assertSame(Booking::UPCOMING, (int) $booking->Status);
        $this->assertSame(1, (int) $this->room(101)->roomStatus);
        $this->assertSame(0, (int) $this->room(101)->ReservationNumber);
        Queue::assertPushed(SendGuestSms::class, 1);   // the code goes out at once
    }

    public function test_a_reservation_for_today_is_still_made_at_once()
    {
        $this->reserve(101, '2026-10-20')->assertJsonPath('result', 'success');
        $this->assertSame(Booking::ACTIVE, (int) DB::table('bookings')->value('Status'));
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
    }

    public function test_a_room_can_not_be_reserved_twice_in_the_same_days_but_can_the_day_the_other_stay_ends()
    {
        $this->reserve(101, '2026-10-24', 2)->assertJsonPath('result', 'success');       // 24 -> 26

        $this->reserve(101, '2026-10-25', 2)->assertJsonPath('result', 'failed');        // inside it
        $this->reserve(101, '2026-10-23', 2)->assertJsonPath('result', 'failed');        // overlaps the start
        $this->reserve(101, '2026-10-26', 2)->assertJsonPath('result', 'success');       // starts the day it ends
        $this->reserve(101, '2026-10-22', 2)->assertJsonPath('result', 'success');       // ends the day it starts
        $this->assertSame(3, DB::table('bookings')->count());
    }

    public function test_a_stay_in_the_house_blocks_the_room_until_it_ends()
    {
        $this->reserve(102, '2026-10-20', 3)->assertJsonPath('result', 'success');       // in the house until the 23rd

        $this->reserve(102, '2026-10-22', 2)->assertJsonPath('result', 'failed');
        $this->reserve(102, '2026-10-23', 2)->assertJsonPath('result', 'success');
    }

    public function test_several_rooms_for_a_later_day_are_checked_and_kept_together()
    {
        $this->reserve(101, '2026-10-24', 2)->assertJsonPath('result', 'success');

        // 101 is taken: the whole reservation is refused
        $this->reserve(102, '2026-10-24', 2, ['multi_rooms' => 1, 'add_rooms_ids' => (string) $this->rooms[101]->id])->assertJsonPath('result', 'failed');
        $this->assertSame(1, DB::table('bookings')->count());

        $answer = $this->reserve(102, '2026-10-24', 2, ['multi_rooms' => 1, 'add_rooms_ids' => (string) $this->rooms[103]->id])->assertJsonPath('result', 'success');
        $booking = DB::table('bookings')->where('id', $answer->json('reservation.id'))->first();
        $this->assertSame('103', $booking->AddRoomNumber);
        $this->assertSame(1, (int) $booking->MultiRooms);
    }

    public function test_reception_lists_and_cancels_the_upcoming_reservations()
    {
        $id = $this->reserve(101, '2026-10-24')->json('reservation.id');
        $this->reserve(102, '2026-10-22')->assertJsonPath('result', 'success');

        $list = $this->getJson('/api/reservations/getUpcomingReservations?my_token=RECEPTION', ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertSame(2, count($list->json('reservations')));
        $this->assertSame(102, (int) $list->json('reservations.0.RoomNumber'));   // the nearest first

        $this->postJson('/api/reservations/cancelUpcomingReservation', ['reservation_id' => $id, 'my_token' => 'CLEANER'], ['X-Hotel' => 'alpha'])->assertStatus(403);
        $this->postJson('/api/reservations/cancelUpcomingReservation', ['reservation_id' => $id, 'my_token' => 'RECEPTION'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        $this->assertSame(Booking::CLOSED, (int) DB::table('bookings')->where('id', $id)->value('Status'));
        // the room can be reserved again for these days
        $this->reserve(101, '2026-10-24')->assertJsonPath('result', 'success');
        // a reservation that is not upcoming is not cancelled by this route
        $this->postJson('/api/reservations/cancelUpcomingReservation', ['reservation_id' => $id, 'my_token' => 'RECEPTION'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');
    }
}
