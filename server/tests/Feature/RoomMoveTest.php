<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Moving a guest to another room during the stay.
 */
class RoomMoveTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
        foreach ([101, 102, 103, 104] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
    }

    private function reserve(int $number, array $extra = []): Booking
    {
        $client = $this->makeClient($this->hotel, '0500000001');
        $this->postJson('/api/reservations/addRoomReservation', array_merge([
          'room_id' => $this->rooms[$number]->id, 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => '0500000001', 'id_type' => 'ID', 'id_number' => '123',
          'start_date' => date('Y-m-d'), 'nights' => 2, 'multi_rooms' => 0, 'add_rooms_ids' => 0, 'client_id' => $client->id, 'guest_control' => 0, 'my_token' => 'RECEPTION',
        ], $extra), ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        return Booking::forHotel($this->hotel->id)->orderByDesc('id')->first();
    }

    private function move($booking, int $from, int $to, string $token = 'RECEPTION', array $extra = [])
    {
        return $this->postJson('/api/reservations/moveRoom', array_merge([
          'reservation_id' => $booking->id, 'from_room_id' => $this->rooms[$from]->id, 'to_room_id' => $this->rooms[$to]->id, 'my_token' => $token,
        ], $extra), ['X-Hotel' => 'alpha']);
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('id', $this->rooms[$number]->id)->first();
    }

    public function test_the_guest_moves_to_a_free_room_and_the_old_room_goes_to_cleaning()
    {
        $booking = $this->reserve(101);

        $this->move($booking, 101, 102, 'RECEPTION', ['reason' => 'noise'])->assertOk()->assertJsonPath('result', 'success')->assertJsonPath('from_room', 101)->assertJsonPath('to_room', 102);

        $this->assertSame(0, (int) $this->room(101)->ReservationNumber);
        $this->assertSame(3, (int) $this->room(101)->roomStatus);          // dirty
        $this->assertSame(2, (int) $this->room(102)->roomStatus);          // occupied
        $this->assertSame($booking->id, (int) $this->room(102)->ReservationNumber);
        $this->assertSame(1, DB::table('serviceorders')->where('roomNumber', 101)->where('dep', 'Cleanup')->where('status', 0)->count());

        $this->assertSame(102, (int) DB::table('bookings')->where('id', $booking->id)->value('RoomNumber'));
        $log = DB::table('room_moves')->first();
        $this->assertSame([101, 102, 'reception', 'noise'], [(int) $log->from_room_number, (int) $log->to_room_number, $log->source, $log->reason]);
        $this->assertGreaterThan(0, (int) $log->moved_by);
    }

    public function test_an_additional_room_of_the_reservation_can_be_moved()
    {
        $booking = $this->reserve(101, ['multi_rooms' => 1, 'add_rooms_ids' => (string) $this->rooms[102]->id]);

        $this->move($booking, 102, 103)->assertJsonPath('result', 'success');

        $fresh = DB::table('bookings')->where('id', $booking->id)->first();
        $this->assertSame(101, (int) $fresh->RoomNumber);
        $this->assertSame('103', $fresh->AddRoomNumber);
        $this->assertSame((string) $this->rooms[103]->id, $fresh->AddRoomId);
        $this->assertSame($booking->id, (int) $this->room(103)->ReservationNumber);
        $this->assertSame($booking->id, (int) $this->room(101)->ReservationNumber);
    }

    public function test_a_move_that_is_not_possible_changes_nothing()
    {
        $booking = $this->reserve(101);
        $other = $this->reserve(102);

        // the new room is taken
        $this->move($booking, 101, 102)->assertJsonPath('result', 'failed');
        // the room does not belong to the reservation
        $this->move($booking, 103, 104)->assertJsonPath('result', 'failed');
        // the same room
        $this->move($booking, 101, 101)->assertStatus(422);
        // a room that is out of service is not free
        DB::table('rooms')->where('id', $this->rooms[103]->id)->update(['roomStatus' => 4]);
        $this->move($booking, 101, 103)->assertJsonPath('result', 'failed');

        $this->assertSame($booking->id, (int) $this->room(101)->ReservationNumber);
        $this->assertSame($other->id, (int) $this->room(102)->ReservationNumber);
        $this->assertSame(0, DB::table('room_moves')->count());
    }

    public function test_a_closed_reservation_can_not_be_moved_and_only_reception_may_move()
    {
        $booking = $this->reserve(101);

        $this->move($booking, 101, 102, 'CLEANER')->assertStatus(403);
        $this->postJson('/api/reservations/moveRoom', ['reservation_id' => $booking->id, 'from_room_id' => $this->rooms[101]->id, 'to_room_id' => $this->rooms[102]->id], ['X-Hotel' => 'alpha'])->assertStatus(401);

        DB::table('bookings')->where('id', $booking->id)->update(['Status' => 0]);
        $this->move($booking, 101, 102)->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('room_moves')->count());
    }
}
