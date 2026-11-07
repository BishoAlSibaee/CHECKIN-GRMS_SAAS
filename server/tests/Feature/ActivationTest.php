<?php

namespace Tests\Feature;

use App\Jobs\NotifyDepartments;
use App\Models\Booking;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * An upcoming reservation becomes active at the check-in time of its hotel; a room that is not ready is replaced and the reception is told.
 */
class ActivationTest extends TestCase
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
        foreach ([101, 102, 103, 201] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        DB::table('rooms')->update(['RoomType' => 'Standard', 'roomStatus' => 1]);
        DB::table('rooms')->where('RoomNumber', 201)->update(['Floor' => 2]);
        Carbon::setTestNow(Carbon::parse('2026-10-25 10:00:00', 'UTC'));   // 13:00 in Riyadh, check-in is at 15:00
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function upcoming(int $number, array $extra = []): Booking
    {
        $client = $this->makeClient($this->hotel, '0500000001');
        return Tenant::runAs($this->hotel, function () use ($number, $client, $extra) {
          $b = new Booking();
          foreach (array_merge([
            'RoomNumber' => $number, 'ClientId' => $client->id, 'Status' => Booking::UPCOMING, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => '2026-10-25', 'Nights' => 2, 'EndDate' => '2026-10-27', 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => '0500000001', 'password' => '',
          ], $extra) as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          return $b;
        });
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    public function test_nothing_happens_before_the_check_in_time_and_the_reservation_activates_at_it()
    {
        $booking = $this->upcoming(101);

        Artisan::call('bookings:activate');
        $this->assertSame(Booking::UPCOMING, (int) DB::table('bookings')->where('id', $booking->id)->value('Status'));
        $this->assertSame(1, (int) $this->room(101)->roomStatus);

        Carbon::setTestNow(Carbon::parse('2026-10-25 12:01:00', 'UTC'));   // 15:01 in Riyadh
        Artisan::call('bookings:activate');
        $this->assertSame(Booking::ACTIVE, (int) DB::table('bookings')->where('id', $booking->id)->value('Status'));
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
        $this->assertSame($booking->id, (int) $this->room(101)->ReservationNumber);
    }

    public function test_a_room_that_is_not_ready_is_replaced_by_a_free_room_of_the_same_type_on_the_same_floor_and_the_reception_is_told()
    {
        Queue::fake();
        DB::table('rooms')->where('RoomNumber', 101)->update(['roomStatus' => 3]);   // dirty: the guest before has left, the room is not cleaned
        $booking = $this->upcoming(101);
        Carbon::setTestNow(Carbon::parse('2026-10-25 12:01:00', 'UTC'));

        Artisan::call('bookings:activate');

        $fresh = DB::table('bookings')->where('id', $booking->id)->first();
        $this->assertSame(Booking::ACTIVE, (int) $fresh->Status);
        $this->assertSame(102, (int) $fresh->RoomNumber);              // the same floor before the other floor
        $this->assertSame(2, (int) $this->room(102)->roomStatus);
        $this->assertSame(3, (int) $this->room(101)->roomStatus);
        $this->assertStringContainsString('Room 101 was not ready', $fresh->ActivationNote);
        $this->assertSame(1, DB::table('room_moves')->where('source', 'system')->where('from_room_number', 101)->where('to_room_number', 102)->count());
        Queue::assertPushed(NotifyDepartments::class, function ($job) {
          return in_array('Reception', $job->departments) && strpos($job->body, 'room 102') !== false;
        });
    }

    public function test_without_a_free_room_the_reservation_stays_upcoming_and_the_reception_is_told_once()
    {
        Queue::fake();
        DB::table('rooms')->update(['roomStatus' => 4]);   // all out of service
        $booking = $this->upcoming(101);
        Carbon::setTestNow(Carbon::parse('2026-10-25 12:01:00', 'UTC'));

        Artisan::call('bookings:activate');
        Artisan::call('bookings:activate');   // the next minute

        $fresh = DB::table('bookings')->where('id', $booking->id)->first();
        $this->assertSame(Booking::UPCOMING, (int) $fresh->Status);
        $this->assertStringContainsString('no free room', $fresh->ActivationNote);
        Queue::assertPushed(NotifyDepartments::class, 1);

        // a room is free again: the next minute the reservation is activated
        DB::table('rooms')->where('RoomNumber', 103)->update(['roomStatus' => 1]);
        Artisan::call('bookings:activate');
        $this->assertSame(Booking::ACTIVE, (int) DB::table('bookings')->where('id', $booking->id)->value('Status'));
        $this->assertSame(103, (int) DB::table('bookings')->where('id', $booking->id)->value('RoomNumber'));
    }

    public function test_a_room_waited_for_by_another_upcoming_reservation_is_not_given_as_a_replacement()
    {
        DB::table('rooms')->where('RoomNumber', 101)->update(['roomStatus' => 3]);
        $first = $this->upcoming(101);
        $second = $this->upcoming(102);
        DB::table('rooms')->whereIn('RoomNumber', [201])->update(['roomStatus' => 4]);
        Carbon::setTestNow(Carbon::parse('2026-10-25 12:01:00', 'UTC'));

        $result = $this->activate($first);

        // 102 is waited for by the second reservation, 103 is free
        $this->assertSame(103, (int) DB::table('bookings')->where('id', $first->id)->value('RoomNumber'));
        $this->assertSame(Booking::UPCOMING, (int) DB::table('bookings')->where('id', $second->id)->value('Status'));
    }

    public function test_reception_activates_a_reservation_by_hand_and_only_reception_can()
    {
        $booking = $this->upcoming(101);

        $this->send('CLEANER', $booking)->assertStatus(403);
        $this->postJson('/api/reservations/activateReservation', ['reservation_id' => $booking->id], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->send('RECEPTION', $booking)->assertOk()->assertJsonPath('result', 'success');
        $this->assertSame(Booking::ACTIVE, (int) DB::table('bookings')->where('id', $booking->id)->value('Status'));
        // a second time: it is not an upcoming reservation any more
        $this->send('RECEPTION', $booking)->assertJsonPath('result', 'failed');
    }

    private function send(string $token, Booking $booking)
    {
        return $this->postJson('/api/reservations/activateReservation', ['reservation_id' => $booking->id, 'my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    private function activate(Booking $booking)
    {
        return Tenant::runAs($this->hotel, function () use ($booking) {
          return app(\App\Http\Controllers\Activations::class)->activate(Booking::find($booking->id));
        });
    }
}
