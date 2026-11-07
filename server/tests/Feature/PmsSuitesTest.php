<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PmsSuiteMap;
use App\Models\Suite;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\SendsPmsEvents;
use Tests\TestCase;

/**
 * A whole-suite booking of the PMS (docs/pms-contract.md, section 5, "Suites"): the reservation carries `suite`, its rooms are exactly the rooms of the suite.
 */
class PmsSuitesTest extends TestCase
{
    use RefreshDatabase, MakesHotels, SendsPmsEvents;

    private $hotel;
    private $rooms = [];
    private $suite;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:30:00', 'UTC'));   // 15:30 in Riyadh on the 24th
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 401, 402, 403] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        DB::table('rooms')->update(['RoomType' => 'Deluxe']);
        $this->linkToPms($this->hotel, $this->rooms);
        // the suite 450 is made of the rooms 401 and 402
        $this->suite = Tenant::runAs($this->hotel, function () {
          $id = DB::table('suites')->insertGetId([
            'SuiteNumber' => 450, 'Rooms' => '401-402', 'RoomsId' => $this->rooms[401]->id.'-'.$this->rooms[402]->id, 'Hotel' => $this->hotel->id,
            'Building' => $this->rooms[401]->Building, 'BuildingId' => $this->rooms[401]->building_id, 'Floor' => $this->rooms[401]->Floor, 'FloorId' => $this->rooms[401]->floor_id, 'Status' => 0, 'created_at' => now(), 'updated_at' => now(),
          ]);
          DB::table('rooms')->whereIn('id', [$this->rooms[401]->id, $this->rooms[402]->id])->update(['SuiteId' => $id, 'SuiteNumber' => 450, 'SuiteStatus' => 1]);
          PmsSuiteMap::create(['code' => '12', 'suite_id' => $id]);
          return Suite::find($id);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function suiteReservation(string $id, array $override = [], array $codes = ['0401', '0402'], bool $suite = true)
    {
        $rooms = array_map(function ($code) { return ['room' => ['code' => $code]]; }, $codes);
        $reservation = $this->pmsReservation(array_merge(['id' => $id, 'check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-26', 'rooms' => $rooms], $suite ? ['suite' => ['id' => '12', 'number' => '450']] : [], $override));
        return $reservation;
    }

    private function send(array $reservation, string $type = 'reservation.created', ?int $version = null)
    {
        return $this->pmsSend([$this->pmsEvent($type, ['reservation' => $reservation], $version)]);
    }

    private function stay(string $type, string $id, array $data = [])
    {
        return $this->pmsSend([$this->pmsEvent($type, ['reservation' => ['id' => $id]] + $data)]);
    }

    private function booking(string $id)
    {
        return DB::table('bookings')->where('source', 'pms')->where('external_id', $id)->first();
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    public function test_a_reservation_with_a_suite_is_a_whole_suite_booking_that_waits_for_its_day()
    {
        $this->send($this->suiteReservation('S1', ['check_in_date' => '2026-10-25', 'check_out_date' => '2026-10-27']))->assertJsonPath('results.0.status', 'accepted');

        $booking = $this->booking('S1');
        $this->assertSame(2, (int) $booking->RoomOrSuite);
        $this->assertSame(450, (int) $booking->RoomNumber);
        $this->assertSame(Booking::UPCOMING, (int) $booking->Status);
        // nothing is occupied yet
        $this->assertSame(1, (int) $this->room(401)->roomStatus);
        $this->assertSame(0, (int) DB::table('suites')->value('Status'));
    }

    public function test_the_same_rooms_without_a_suite_are_two_ordinary_rooms()
    {
        $this->send($this->suiteReservation('R1', [], ['0401', '0402'], false))->assertJsonPath('results.0.status', 'accepted');
        $booking = $this->booking('R1');
        $this->assertSame(1, (int) $booking->RoomOrSuite);
        $this->assertSame(401, (int) $booking->RoomNumber);
    }

    public function test_a_suite_that_is_not_linked_or_whose_rooms_are_not_its_rooms_is_refused()
    {
        $this->send($this->suiteReservation('S2', ['suite' => ['id' => '99', 'number' => '460']]))->assertJsonPath('results.0.reason', 'unknown_suite');
        // one room of the suite only
        $this->send($this->suiteReservation('S3', [], ['0401']))->assertJsonPath('results.0.reason', 'suite_mismatch');
        // the rooms of the suite and another room
        $this->send($this->suiteReservation('S4', [], ['0401', '0402', '0403']))->assertJsonPath('results.0.reason', 'suite_must_be_alone');
        // a room that is not a member
        $this->send($this->suiteReservation('S5', [], ['0401', '0403']))->assertJsonPath('results.0.reason', 'suite_mismatch');
        $this->assertNull($this->booking('S2'));
    }

    public function test_a_suite_blocks_its_rooms_in_the_same_days_and_a_room_blocks_the_suite()
    {
        $this->send($this->suiteReservation('S6'))->assertJsonPath('results.0.status', 'accepted');
        // one of its rooms, booked as an ordinary room in the same days
        $this->send($this->pmsReservation(['id' => 'R2', 'rooms' => [['room' => ['code' => '0402']]]]))->assertJsonPath('results.0.reason', 'room_not_free');
        // and the other way: a room is booked, then the suite
        $this->send($this->pmsReservation(['id' => 'R3', 'check_in_date' => '2026-10-28', 'check_out_date' => '2026-10-30', 'rooms' => [['room' => ['code' => '0401']]]]))->assertJsonPath('results.0.status', 'accepted');
        $this->send($this->suiteReservation('S7', ['check_in_date' => '2026-10-29', 'check_out_date' => '2026-10-31']))->assertJsonPath('results.0.reason', 'room_not_free');
        // a stay that ends the day another starts does not block
        $this->send($this->suiteReservation('S8', ['check_in_date' => '2026-10-26', 'check_out_date' => '2026-10-28']))->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_the_check_in_takes_the_suite_and_both_its_rooms_and_the_check_out_frees_them()
    {
        $this->send($this->suiteReservation('S9'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S9')->assertJsonPath('results.0.status', 'accepted');

        $booking = $this->booking('S9');
        $this->assertSame(Booking::ACTIVE, (int) $booking->Status);
        $this->assertSame(1, (int) DB::table('suites')->value('Status'));
        foreach ([401, 402] as $number) {
          $this->assertSame(2, (int) $this->room($number)->roomStatus);
          $this->assertSame(2, (int) $this->room($number)->SuiteStatus);
          $this->assertSame((int) $booking->id, (int) $this->room($number)->ReservationNumber);
        }

        $this->stay('stay.checked_out', 'S9', ['rooms' => [['room' => ['code' => '0401']], ['room' => ['code' => '0402']]]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, (int) $this->booking('S9')->Status);
        $this->assertSame(0, (int) DB::table('suites')->value('Status'));
        foreach ([401, 402] as $number) {
          $this->assertSame(3, (int) $this->room($number)->roomStatus);   // dirty
          $this->assertSame(0, (int) $this->room($number)->ReservationNumber);
          $this->assertSame(1, (int) $this->room($number)->SuiteStatus);
        }
    }

    public function test_a_suite_whose_room_is_not_ready_is_not_taken_and_not_replaced()
    {
        $this->send($this->suiteReservation('S10'))->assertJsonPath('results.0.status', 'accepted');
        DB::table('rooms')->where('RoomNumber', 402)->update(['roomStatus' => 3]);   // dirty
        $this->stay('stay.checked_in', 'S10')->assertJsonPath('results.0.reason', 'room_not_ready');
        $this->assertSame(Booking::UPCOMING, (int) $this->booking('S10')->Status);
        $this->assertSame(1, (int) $this->room(401)->roomStatus);   // the other room was not taken
        $this->assertSame(0, (int) DB::table('suites')->value('Status'));
    }

    public function test_extend_and_shorten_follow_the_suite_and_a_conflict_with_a_room_is_refused()
    {
        $this->send($this->suiteReservation('S11'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S11');
        $this->stay('stay.extended', 'S11', ['rooms' => [['room' => ['code' => '0401'], 'check_out_date' => '2026-10-28'], ['room' => ['code' => '0402'], 'check_out_date' => '2026-10-28']]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame('2026-10-28', substr($this->booking('S11')->EndDate, 0, 10));

        $this->send($this->pmsReservation(['id' => 'R4', 'check_in_date' => '2026-10-29', 'check_out_date' => '2026-10-31', 'rooms' => [['room' => ['code' => '0402']]]]))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.extended', 'S11', ['rooms' => [['room' => ['code' => '0401'], 'check_out_date' => '2026-10-30']]])->assertJsonPath('results.0.reason', 'room_not_free');
        $this->stay('stay.shortened', 'S11', ['rooms' => [['room' => ['code' => '0401'], 'check_out_date' => '2026-10-27']]])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame('2026-10-27', substr($this->booking('S11')->EndDate, 0, 10));
    }

    public function test_the_moves_of_one_room_of_a_suite_and_the_partial_cancel_are_refused()
    {
        $this->send($this->suiteReservation('S12'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S12');
        $this->stay('room.moved', 'S12', ['from_room' => ['code' => '0401'], 'to_room' => ['code' => '0403']])->assertJsonPath('results.0.reason', 'suite_move_unsupported');
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => 'S12'], 'rooms' => [['room' => ['code' => '0402']]]])])->assertJsonPath('results.0.reason', 'suite_partial_cancel');
        $this->stay('stay.checked_out', 'S12', ['rooms' => [['room' => ['code' => '0401']]]])->assertJsonPath('results.0.reason', 'suite_partial_cancel');
        $this->assertSame(Booking::ACTIVE, (int) $this->booking('S12')->Status);
    }

    public function test_a_stay_goes_from_the_suite_to_ordinary_rooms_in_one_event_and_back()
    {
        $this->send($this->suiteReservation('S13'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S13');

        // the final state of the stay: two ordinary rooms (no suite)
        $this->send($this->suiteReservation('S13', [], ['0101', '0102'], false), 'reservation.updated')->assertJsonPath('results.0.status', 'accepted');
        $booking = $this->booking('S13');
        $this->assertSame(1, (int) $booking->RoomOrSuite);
        $this->assertSame(2, (int) $this->room(101)->roomStatus);
        $this->assertSame(2, (int) $this->room(102)->roomStatus);
        $this->assertSame(1, (int) $this->room(101)->SuiteStatus === 2 ? 0 : 1);
        foreach ([401, 402] as $number) {
          $this->assertSame(3, (int) $this->room($number)->roomStatus);   // left dirty
          $this->assertSame(0, (int) $this->room($number)->ReservationNumber);
        }
        $this->assertSame(0, (int) DB::table('suites')->value('Status'));
        $this->assertSame(2, DB::table('room_moves')->where('booking_id', $booking->id)->where('source', 'pms')->count());

        // the guest goes back to the suite: its rooms must be clean first
        DB::table('rooms')->whereIn('RoomNumber', [401, 402])->update(['roomStatus' => 1]);
        $this->send($this->suiteReservation('S13'), 'reservation.updated')->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(2, (int) $this->booking('S13')->RoomOrSuite);
        $this->assertSame(1, (int) DB::table('suites')->value('Status'));
        $this->assertSame(2, (int) $this->room(401)->SuiteStatus);
        $this->assertSame(3, (int) $this->room(101)->roomStatus);
    }

    public function test_a_move_to_rooms_or_a_suite_that_are_not_free_is_refused_and_nothing_changes()
    {
        $this->send($this->suiteReservation('S14'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S14');
        DB::table('rooms')->where('RoomNumber', 102)->update(['roomStatus' => 3]);
        $this->send($this->suiteReservation('S14', [], ['0101', '0102'], false), 'reservation.updated')->assertJsonPath('results.0.reason', 'room_not_free');
        $this->assertSame(2, (int) $this->booking('S14')->RoomOrSuite);
        $this->assertSame(2, (int) $this->room(401)->roomStatus);
        $this->assertSame(1, (int) DB::table('suites')->value('Status'));
    }

    public function test_a_whole_suite_stay_is_in_the_reconciliation_with_the_codes_of_its_rooms()
    {
        $this->send($this->suiteReservation('S15'))->assertJsonPath('results.0.status', 'accepted');
        $this->stay('stay.checked_in', 'S15');
        Tenant::runAs($this->hotel, function () {
          $ours = app(\App\Services\Pms\PmsReconciler::class)->ours('2026-10-25');
          $this->assertSame(['0401', '0402'], $ours['reservations'][0]['rooms']);
        });
    }
}
