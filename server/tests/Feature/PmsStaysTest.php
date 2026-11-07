<?php

namespace Tests\Feature;

use App\Jobs\NotifyDepartments;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\SendsPmsEvents;
use Tests\TestCase;

/**
 * The stays and the rooms the PMS tells about (docs/pms-contract.md, section 5).
 */
class PmsStaysTest extends TestCase
{
    use RefreshDatabase, MakesHotels, SendsPmsEvents;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:30:00', 'UTC'));   // 15:30 in Riyadh on the 24th
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 103, 104] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        DB::table('rooms')->update(['RoomType' => 'Deluxe']);
        $this->linkToPms($this->hotel, $this->rooms);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reserve(string $id, array $codes, string $in = '2026-10-24', string $out = '2026-10-26')
    {
        $rooms = array_map(function ($code) { return ['room' => ['code' => $code]]; }, $codes);
        return $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation(['id' => $id, 'check_in_date' => $in, 'check_out_date' => $out, 'rooms' => $rooms])])]);
    }

    private function stay(string $type, string $id, array $data = [], ?int $version = null)
    {
        return $this->pmsSend([$this->pmsEvent($type, ['reservation' => ['id' => $id]] + $data, $version)]);
    }

    private function booking(string $id = '9001')
    {
        return DB::table('bookings')->where('source', 'pms')->where('external_id', $id)->first();
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    public function test_checked_in_activates_the_reservation_and_it_is_repeatable()
    {
        $this->reserve('9001', ['0101'])->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', '9001', ['rooms' => [['room' => ['code' => '0101'], 'checked_in_at' => '2026-10-24T15:20:00+03:00']]])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame(Booking::ACTIVE, (int) $this->booking()->Status);
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
        $this->assertSame((int) $this->booking()->id, (int) $this->room(101)->ReservationNumber);
        // again (a new event): nothing more to do
        $this->stay('stay.checked_in', '9001')->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_checked_in_of_a_room_that_is_not_ready_is_refused_and_the_reception_is_told_which_rooms_are_free()
    {
        Queue::fake();
        DB::table('rooms')->where('RoomNumber', 101)->update(['roomStatus' => 3]);   // dirty
        $this->reserve('9001', ['0101']);

        $this->stay('stay.checked_in', '9001')->assertJsonPath('results.0.status', 'rejected')->assertJsonPath('results.0.reason', 'room_not_ready');

        $this->assertSame(Booking::UPCOMING, (int) $this->booking()->Status);
        $this->assertSame(1, (int) $this->room(102)->roomStatus);   // GRMS did not move the guest by itself
        Queue::assertPushed(NotifyDepartments::class, function ($job) {
          return strpos($job->body, 'Free rooms of the same type: 102, 103, 104') !== false && strpos($job->body, 'Move the guest in the PMS') !== false;
        });
        // the room is cleaned and the PMS sends the check in again (a new version)
        DB::table('rooms')->where('RoomNumber', 101)->update(['roomStatus' => 1]);
        $this->stay('stay.checked_in', '9001')->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::ACTIVE, (int) $this->booking()->Status);
    }

    public function test_an_event_of_a_reservation_that_is_not_known_is_refused_for_review()
    {
        $this->stay('stay.checked_in', '4040')->assertJsonPath('results.0.reason', 'reservation_not_found');
        $this->stay('stay.checked_out', '4040')->assertJsonPath('results.0.reason', 'reservation_not_found');
        $this->stay('stay.extended', '4040', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => '2026-10-30']]])->assertJsonPath('results.0.reason', 'reservation_not_found');
    }

    public function test_checked_out_frees_the_rooms_dirty_and_a_single_room_of_a_reservation_can_go_alone()
    {
        $this->reserve('9001', ['0101', '0102']);
        $this->stay('stay.checked_in', '9001');

        $this->stay('stay.checked_out', '9001', ['rooms' => [['room' => ['code' => '0102'], 'checked_out_at' => '2026-10-24T18:00:00+03:00']]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame([3, 0], [(int) $this->room(102)->roomStatus, (int) $this->room(102)->ReservationNumber]);
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
        $this->assertSame(Booking::ACTIVE, (int) $this->booking()->Status);

        $this->stay('stay.checked_out', '9001', ['rooms' => [['room' => ['code' => '0101']]]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking()->Status);
        $this->assertSame(3, (int) $this->room(101)->roomStatus);
        $this->assertSame(2, DB::table('serviceorders')->where('dep', 'Cleanup')->count());
    }

    public function test_checked_out_without_rooms_ends_the_whole_stay_and_one_that_never_started_is_closed()
    {
        $this->reserve('9001', ['0101', '0102']);
        $this->stay('stay.checked_in', '9001');
        $this->stay('stay.checked_out', '9001')->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking()->Status);
        $this->assertSame([3, 3], [(int) $this->room(101)->roomStatus, (int) $this->room(102)->roomStatus]);

        $this->reserve('9002', ['0103'], '2026-10-27', '2026-10-28');
        $this->stay('stay.checked_out', '9002')->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking('9002')->Status);
        $this->assertSame(1, (int) $this->room(103)->roomStatus);
    }

    public function test_a_longer_or_a_shorter_stay_changes_the_end_date()
    {
        $this->reserve('9001', ['0101']);
        $this->stay('stay.checked_in', '9001');

        $this->stay('stay.extended', '9001', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => '2026-10-29']]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(['2026-10-29', 5], [substr($this->booking()->EndDate, 0, 10), (int) $this->booking()->Nights]);

        $this->stay('stay.shortened', '9001', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => '2026-10-25']]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(['2026-10-25', 1], [substr($this->booking()->EndDate, 0, 10), (int) $this->booking()->Nights]);

        // not a date, or an end before the start
        $this->stay('stay.extended', '9001', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => 'soon']]])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->stay('stay.shortened', '9001', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => '2026-10-23']]])->assertJsonPath('results.0.reason', 'invalid_value');
        $this->stay('stay.extended', '9001', ['rooms' => []])->assertJsonPath('results.0.reason', 'invalid_value');
    }

    public function test_a_longer_stay_that_runs_into_the_next_reservation_of_the_room_is_refused()
    {
        $this->reserve('9001', ['0101']);
        $this->stay('stay.checked_in', '9001');
        $this->reserve('9002', ['0101'], '2026-10-26', '2026-10-28');   // the room is free again on the 26th

        $this->stay('stay.extended', '9001', ['rooms' => [['room' => ['code' => '0101'], 'check_out_date' => '2026-10-27']]])->assertJsonPath('results.0.reason', 'room_not_free');
        $this->assertSame('2026-10-26', substr($this->booking()->EndDate, 0, 10));
    }

    public function test_a_guest_moved_in_the_pms_is_moved_in_grms()
    {
        $this->reserve('9001', ['0101']);
        $this->stay('stay.checked_in', '9001');

        $this->stay('room.moved', '9001', ['from_room' => ['code' => '0101'], 'to_room' => ['code' => '0103'], 'moved_at' => '2026-10-24T19:00:00+03:00'])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame(103, (int) $this->booking()->RoomNumber);
        $this->assertSame([3, 0, 2], [(int) $this->room(101)->roomStatus, (int) $this->room(101)->ReservationNumber, (int) $this->room(103)->roomStatus]);
        $log = DB::table('room_moves')->first();
        $this->assertSame(['pms', 0, 101, 103], [$log->source, (int) $log->moved_by, (int) $log->from_room_number, (int) $log->to_room_number]);
    }

    public function test_a_move_that_cannot_be_made_is_refused_with_its_reason()
    {
        $this->reserve('9001', ['0101']);
        $this->stay('stay.checked_in', '9001');
        $this->reserve('9002', ['0102']);
        $this->stay('stay.checked_in', '9002');

        $this->stay('room.moved', '9001', ['from_room' => ['code' => '0101'], 'to_room' => ['code' => '0102']])->assertJsonPath('results.0.reason', 'room_not_free');
        $this->stay('room.moved', '9001', ['from_room' => ['code' => '0103'], 'to_room' => ['code' => '0104']])->assertJsonPath('results.0.reason', 'room_mismatch');
        $this->stay('room.moved', '9001', ['from_room' => ['code' => '0101'], 'to_room' => ['code' => '0999']])->assertJsonPath('results.0.reason', 'unknown_room');
        $this->assertSame(101, (int) $this->booking()->RoomNumber);
    }

    public function test_the_room_of_a_reservation_that_has_not_started_changes_without_occupying_anything()
    {
        $this->reserve('9001', ['0101'], '2026-10-27', '2026-10-29');

        $this->stay('room.moved', '9001', ['from_room' => ['code' => '0101'], 'to_room' => ['code' => '0104']])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(104, (int) $this->booking()->RoomNumber);
        $this->assertSame([1, 1], [(int) $this->room(101)->roomStatus, (int) $this->room(104)->roomStatus]);
        $this->assertSame(0, DB::table('room_moves')->count());
    }

    public function test_the_pms_puts_a_room_out_of_order_and_brings_it_back()
    {
        $this->pmsSend([$this->pmsEvent('room.blocked', ['room' => ['code' => '0103'], 'reason' => 'leak'])])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(4, (int) $this->room(103)->roomStatus);
        // again: nothing more to do
        $this->pmsSend([$this->pmsEvent('room.blocked', ['room' => ['code' => '0103']])])->assertJsonPath('results.0.status', 'accepted');

        $this->pmsSend([$this->pmsEvent('room.unblocked', ['room' => ['code' => '0103']])])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(1, (int) $this->room(103)->roomStatus);
        $this->pmsSend([$this->pmsEvent('room.unblocked', ['room' => ['code' => '0103']])])->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_an_occupied_room_cannot_be_put_out_of_order_and_an_unknown_room_is_refused()
    {
        $this->reserve('9001', ['0101']);
        $this->stay('stay.checked_in', '9001');

        $this->pmsSend([$this->pmsEvent('room.blocked', ['room' => ['code' => '0101']])])->assertJsonPath('results.0.reason', 'room_occupied');
        $this->pmsSend([$this->pmsEvent('room.blocked', ['room' => ['code' => '0999']])])->assertJsonPath('results.0.reason', 'unknown_room');
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
    }
}
