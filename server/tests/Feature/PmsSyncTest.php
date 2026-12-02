<?php

namespace Tests\Feature;

use App\Jobs\SendGuestSms;
use App\Models\Booking;
use App\Models\PmsRevenueCode;
use App\Models\PmsRoomMap;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\TalksToSimulatedPms;
use Tests\TestCase;

/**
 * The first synchronisation of a hotel whose PMS already works (docs/pms-contract.md, section 8b).
 */
class PmsSyncTest extends TestCase
{
    use RefreshDatabase, MakesHotels, TalksToSimulatedPms;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:30:00', 'UTC'));
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 103] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToSimulatedPms($this->hotel, []);   // no room is linked yet: the synchronisation does it
        $this->pms->rooms = [
          ['code' => '0101', 'number' => 101], ['code' => '0102', 'number' => 102], ['code' => '0103', 'number' => 103], ['code' => '0999', 'number' => 999],
        ];
        $this->pms->revenueCodes = [['code' => 'FNB-001', 'name' => 'Restaurant'], ['code' => 'FNB-002', 'name' => 'Cafe']];
        $this->pms->reservations = [
          '1' => ['id' => '1', 'version' => 4, 'check_in_date' => '2026-10-22', 'check_out_date' => '2026-10-26', 'rooms' => [['room' => ['code' => '0101']]], 'in_house' => true],
          '2' => ['id' => '2', 'version' => 1, 'check_in_date' => '2026-10-27', 'check_out_date' => '2026-10-29', 'rooms' => [['room' => ['code' => '0102']]], 'in_house' => false],
          '3' => ['id' => '3', 'version' => 2, 'check_in_date' => '2026-10-28', 'check_out_date' => '2026-10-30', 'rooms' => [['room' => ['code' => '0999']]], 'in_house' => false],
        ];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sync(array $options = []): string
    {
        Artisan::call('pms:sync', ['hotel' => 'alpha'] + $options);
        return Artisan::output();
    }

    private function booking(string $id)
    {
        return DB::table('bookings')->where('source', 'pms')->where('external_id', $id)->first();
    }

    private function map()
    {
        return Tenant::runAs($this->hotel, function () { return PmsRoomMap::pluck('room_id', 'code')->all(); });
    }

    public function test_the_synchronisation_links_the_rooms_brings_the_reservations_and_keeps_the_codes()
    {
        Queue::fake();
        $this->sync();

        // 0999 is not a room of GRMS: left for the manager
        $this->assertSame(['0101' => $this->rooms[101]->id, '0102' => $this->rooms[102]->id, '0103' => $this->rooms[103]->id], $this->map());
        $this->assertSame(['FNB-001', 'FNB-002'], Tenant::runAs($this->hotel, function () { return PmsRevenueCode::orderBy('code')->pluck('code')->all(); }));

        // the guest in the house is in the house, the next ones wait for their day, the one in a room that is not known is refused
        $this->assertSame(Booking::ACTIVE, (int) $this->booking('1')->Status);
        $this->assertSame(2, (int) DB::table('rooms')->where('id', $this->rooms[101]->id)->value('roomStatus'));
        $this->assertSame(Booking::UPCOMING, (int) $this->booking('2')->Status);
        $this->assertNull($this->booking('3'));
    }

    public function test_the_report_says_what_was_linked_and_what_the_manager_has_to_do()
    {
        Queue::fake();
        $output = $this->sync();

        $this->assertStringContainsString('Rooms: 3 linked, 0 already linked, 1 to link by the manager (0999)', $output);
        $this->assertStringContainsString('Reservations: 3 seen', $output);
        $this->assertStringContainsString('refused 1 event(s): unknown_room', $output);
        $this->assertStringContainsString('Revenue codes: 2', $output);
    }

    public function test_the_guests_in_the_house_get_no_code_unless_it_is_asked_and_the_next_ones_get_it_at_once()
    {
        Queue::fake();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $this->sync();
        // the guest of the house: none; the upcoming one: the code (the reservation 3 was refused)
        Queue::assertPushed(SendGuestSms::class, 1);
    }

    public function test_the_codes_of_the_guests_in_the_house_go_out_when_it_is_asked()
    {
        Queue::fake();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $this->sync(['--send-codes' => true]);
        Queue::assertPushed(SendGuestSms::class, 2);
    }

    public function test_it_can_be_run_again_and_changes_nothing_that_is_already_right()
    {
        Queue::fake();
        $this->sync();
        $before = DB::table('bookings')->count();
        $firstBooking = $this->booking('1');

        // the manager maps the room that was missing; the second run brings the reservation that was refused
        Tenant::runAs($this->hotel, function () { PmsRoomMap::create(['code' => '0999', 'room_id' => $this->rooms[103]->id]); });
        $output = $this->sync();

        $this->assertStringContainsString('Rooms: 0 linked, 4 already linked, 0 to link', $output);
        $this->assertSame($before + 1, DB::table('bookings')->count());
        $this->assertSame(Booking::UPCOMING, (int) $this->booking('3')->Status);
        $this->assertSame($firstBooking->id, $this->booking('1')->id);
        $this->assertSame(Booking::ACTIVE, (int) $this->booking('1')->Status);
    }

    public function test_a_hotel_whose_reservations_are_not_live_only_gets_the_report()
    {
        Queue::fake();
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--reservations' => 'shadow', '--stays' => 'shadow']);
        $output = $this->sync();

        $this->assertStringContainsString('report only: nothing was changed', $output);
        $this->assertStringContainsString('Rooms: 3 linked', $output);
        $this->assertSame([], $this->map());
        $this->assertSame(0, DB::table('bookings')->count());
        $this->assertSame(0, Tenant::runAs($this->hotel, function () { return PmsRevenueCode::count(); }));
    }

    public function test_dry_run_changes_nothing_even_when_live()
    {
        Queue::fake();
        $this->sync(['--dry-run' => true]);
        $this->assertSame([], $this->map());
        $this->assertSame(0, DB::table('bookings')->count());
    }

    public function test_the_pages_of_the_snapshot_are_followed_to_the_end()
    {
        Queue::fake();
        // three reservations are two pages
        $this->sync();
        $this->assertCount(2, array_filter($this->pms->requests, function ($r) { return $r[1] === '/snapshot'; }));
    }

    public function test_a_pms_that_does_not_answer_is_an_error_and_changes_nothing()
    {
        Queue::fake();
        $this->pms->failNext(503);
        $output = $this->sync();
        $this->assertStringContainsString('HTTP 503', $output);
        $this->assertSame(0, DB::table('bookings')->count());
    }

    // GRMS tells the PMS how each linked room is now: 102 dirty and 103 clean are sent; 101 is occupied by the guest the synchronisation checks in (the stays tell about it)
    private function roomsInTheirStates(): void
    {
        Tenant::runAs($this->hotel, function () {
          foreach ([101 => 1, 102 => 3, 103 => 1] as $number => $status) {
            $room = \App\Models\Room::where('RoomNumber', $number)->first();
            $room->roomStatus = $status;
            $room->save();
          }
        });
    }

    private function housekeepingEvents(): array
    {
        return Tenant::runAs($this->hotel, function () {
          return \App\Models\PmsOutbox::where('type', 'room.housekeeping_status_changed')->orderBy('entity_id')->get()
            ->map(function ($row) { return json_decode($row->payload, true)['data']['room']['code'].':'.json_decode($row->payload, true)['data']['status']; })->all();
        });
    }

    public function test_the_synchronisation_sends_the_state_of_every_linked_room_to_the_pms()
    {
        $this->roomsInTheirStates();
        $this->assertSame([], $this->housekeepingEvents());      // the rooms were not linked yet: nothing was sent when they changed

        $output = $this->sync();

        $this->assertSame(['0102:dirty', '0103:clean'], $this->housekeepingEvents());
        $this->assertStringContainsString('Room states for the PMS (housekeeping flow live): 2 sent, 1 occupied', $output);

        // run again (after an outage): the same rooms are told again with their state of now
        $this->sync();
        $this->assertSame(['0102:dirty', '0102:dirty', '0103:clean', '0103:clean'], $this->housekeepingEvents());
    }

    public function test_a_report_only_run_sends_no_room_state()
    {
        $this->roomsInTheirStates();
        $this->sync();                                          // the rooms are linked now
        Tenant::runAs($this->hotel, function () { \App\Models\PmsOutbox::where('type', 'room.housekeeping_status_changed')->delete(); });

        $output = $this->sync(['--dry-run' => true]);

        $this->assertSame([], $this->housekeepingEvents());
        $this->assertStringContainsString('2 would be sent', $output);
    }
}
