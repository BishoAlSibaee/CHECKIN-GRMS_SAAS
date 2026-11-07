<?php

namespace Tests\Contract;

use App\Models\Booking;
use App\Models\PmsCharge;
use App\Models\PmsOutbox;
use App\Models\Room;
use App\Services\TokenService;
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
 * The conformance suite of docs/pms-contract.md, section 11: what a link between GRMS and a PMS must do, whatever the PMS is.
 * It runs against the simulator (tests/Support/PmsSimulator). A driver for a real PMS (native, Opera Cloud, Protel...) runs the same
 * scenarios against the sandbox of its PMS before a hotel goes live.
 *
 * Scenarios: a duplicate event, events out of order, a charge that is refused, a charge that is repeated, a timeout, a room that is not mapped,
 * a guest that moved, a request with a wrong signature, and a whole day of a stay.
 */
class ContractConformanceTest extends TestCase
{
    use RefreshDatabase, MakesHotels, TalksToSimulatedPms;

    private $hotel;
    private $rooms = [];
    private $restaurant;
    private $roomToken;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:30:00', 'UTC'));
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 103] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToSimulatedPms($this->hotel, [101 => $this->rooms[101], 102 => $this->rooms[102]]);   // 103 is not linked
        config(['tokens.modes.room' => 'enforce']);
        $this->roomToken = app(TokenService::class)->issueRoomToken($this->rooms[101])['token'];
        Queue::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reservation(string $id, array $codes = ['0101'], string $in = '2026-10-24', string $out = '2026-10-26', ?int $version = null)
    {
        $rooms = array_map(function ($code) { return ['room' => ['code' => $code]]; }, $codes);
        $reservation = $this->pmsReservation(['id' => $id, 'check_in_date' => $in, 'check_out_date' => $out, 'rooms' => $rooms]);
        $answer = $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $reservation], $version)]);
        $this->pms->reservations[$id] = ['id' => $id, 'check_in_date' => $in, 'check_out_date' => $out, 'rooms' => $codes];
        return $answer;
    }

    private function status(string $id): ?int
    {
        $row = DB::table('bookings')->where('source', 'pms')->where('external_id', $id)->first();
        return $row ? (int) $row->Status : null;
    }

    private function room(int $number)
    {
        return DB::table('rooms')->where('RoomNumber', $number)->first();
    }

    private function item(float $price): int
    {
        $facility = Tenant::runAs($this->hotel, function () {
          $kind = new \App\Models\Facilitytype();
          $kind->Name = 'Restaurant';
          $kind->save();
          $f = new \App\Models\Facility();
          $f->TypeId = $kind->id;
          $f->TypeName = 'Restaurant';
          $f->Name = 'Restaurant';
          $f->Control = 0;
          $f->photo = '';
          $f->save();
          return $f;
        });
        $this->restaurant = $facility;
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        $id = DB::table('restaurantitems')->insertGetId(['Hotel' => $this->hotel->id, 'facility_id' => $facility->id, 'restaurantmenue_id' => 1, 'menu' => 'm', 'name' => 'Burger', 'desc' => 'd', 'price' => $price, 'descount' => 0, 'photo' => '']);
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        return $id;
    }

    private function order(int $itemId)
    {
        return $this->postJson('/api/facilitys/addRestaurantOrder', [
          'room_id' => $this->rooms[101]->id, 'facility_id' => $this->restaurant->id, 'countItems' => 1, 'itemNo0' => $itemId, 'quantity0' => 2, 'my_token' => $this->roomToken,
        ], ['X-Hotel' => 'alpha']);
    }

    private function send()
    {
        Artisan::call('pms:send', ['hotel' => 'alpha']);
    }

    private function charges()
    {
        return Tenant::runAs($this->hotel, function () { return PmsCharge::orderBy('id')->get(); });
    }

    // ---------------------------------------------------------------- what the PMS sends to GRMS

    public function test_a_duplicate_event_is_applied_once_and_answered_as_a_duplicate()
    {
        $event = $this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation()], 1, 'dup-1');
        $this->pmsSend([$event])->assertJsonPath('results.0.status', 'accepted');
        $this->pmsSend([$event])->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(1, DB::table('bookings')->count());
    }

    public function test_events_that_arrive_out_of_order_leave_the_latest_state()
    {
        $this->reservation('9001', ['0101'], '2026-10-24', '2026-10-26', 1);
        // the version 3 (a longer stay) arrives before the version 2 (a shorter one)
        $this->pmsSend([$this->pmsEvent('reservation.updated', ['reservation' => $this->pmsReservation(['check_out_date' => '2026-10-30'])], 3)])->assertJsonPath('results.0.status', 'accepted');
        $this->pmsSend([$this->pmsEvent('reservation.updated', ['reservation' => $this->pmsReservation(['check_out_date' => '2026-10-28'])], 2)])->assertJsonPath('results.0.status', 'stale');

        $this->assertSame('2026-10-30', substr(DB::table('bookings')->value('EndDate'), 0, 10));
        // and a cancellation that arrives before the creation: the creation is stale
        $this->pmsSend([$this->pmsEvent('reservation.cancelled', ['reservation' => ['id' => '7777']], 2)])->assertJsonPath('results.0.status', 'accepted');
        $this->reservation('7777', ['0102'], '2026-10-24', '2026-10-26', 1)->assertJsonPath('results.0.status', 'stale');
        $this->assertNull($this->status('7777'));
    }

    public function test_a_room_that_is_not_mapped_is_refused_and_never_guessed()
    {
        $this->reservation('9001', ['0103'])->assertJsonPath('results.0.status', 'rejected')->assertJsonPath('results.0.reason', 'unknown_room');
        // 103 is a room of GRMS, "0103" looks like it, and still nothing is guessed
        $this->assertNull($this->status('9001'));
        $this->reservation('9002', ['103'])->assertJsonPath('results.0.reason', 'unknown_room');
    }

    public function test_a_guest_that_moved_is_in_the_other_room_and_the_old_room_goes_to_cleaning()
    {
        $this->reservation('9001', ['0101']);
        $this->pmsSend([$this->pmsEvent('stay.checked_in', ['reservation' => ['id' => '9001']])])->assertJsonPath('results.0.status', 'accepted');
        $this->pmsSend([$this->pmsEvent('room.moved', ['reservation' => ['id' => '9001'], 'from_room' => ['code' => '0101'], 'to_room' => ['code' => '0102'], 'moved_at' => '2026-10-24T19:00:00+03:00'])])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame([3, 0, 2], [(int) $this->room(101)->roomStatus, (int) $this->room(101)->ReservationNumber, (int) $this->room(102)->roomStatus]);
        $this->assertSame(102, (int) DB::table('bookings')->value('RoomNumber'));
    }

    public function test_the_modes_decide_what_a_message_does()
    {
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--reservations' => 'shadow']);
        $this->reservation('9001')->assertJsonPath('results.0.status', 'accepted');
        $this->assertNull($this->status('9001'));   // shadow: answered, nothing changed
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--reservations' => 'off']);
        $this->reservation('9002')->assertJsonPath('results.0.reason', 'flow_off');
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--reservations' => 'live', '--protocol' => 'legacy']);
        $this->reservation('9003')->assertStatus(409);
    }

    // ---------------------------------------------------------------- what GRMS sends to the PMS

    public function test_a_charge_is_posted_once_and_a_repeat_of_it_is_not_posted_again()
    {
        $this->reservation('9001');
        $this->pmsSend([$this->pmsEvent('stay.checked_in', ['reservation' => ['id' => '9001']])]);
        $this->order($this->item(40))->assertJsonPath('result', 'success');
        $this->send();

        $this->assertSame(['posted'], $this->charges()->pluck('status')->all());
        $this->assertCount(1, $this->pms->charges);
        $this->assertSame(8000, array_values($this->pms->charges)[0]['body']['total']['amount']);

        // the answer got lost and GRMS sends it again: the simulator, like any PMS, has it once
        $charge = $this->charges()->first();
        Tenant::runAs($this->hotel, function () use ($charge) { PmsCharge::where('id', $charge->id)->update(['status' => 'pending', 'next_attempt_at' => now()]); });
        $this->send();
        $this->assertCount(1, $this->pms->charges);
        $this->assertSame('posted', $this->charges()->first()->status);
    }

    public function test_a_charge_that_is_refused_is_not_repeated_and_waits_for_the_reception()
    {
        $this->reservation('9001');
        $this->pmsSend([$this->pmsEvent('stay.checked_in', ['reservation' => ['id' => '9001']])]);
        $this->pms->checkedOut[] = '9001';   // the PMS checked the guest out meanwhile
        $this->order($this->item(40));
        $this->send();
        Carbon::setTestNow(now()->addDay());
        $this->send();

        $charge = $this->charges()->first();
        $this->assertSame(['rejected', 'guest_checked_out'], [$charge->status, $charge->reason]);
        $this->assertCount(0, $this->pms->charges);
        $this->assertCount(1, array_filter($this->pms->requests, function ($r) { return $r[1] === '/charges'; }));
    }

    public function test_a_timeout_is_repeated_with_the_same_event_and_it_reaches_the_pms_once()
    {
        $this->pms->dropConnection = true;
        Tenant::runAs($this->hotel, function () {
          $room = Room::find($this->rooms[101]->id);
          $room->roomStatus = 3;
          $room->save();
        });
        $this->send();
        $this->assertSame(1, (int) Tenant::runAs($this->hotel, function () { return PmsOutbox::first()->attempts; }));

        $this->pms->dropConnection = false;
        Carbon::setTestNow(now()->addSeconds(11));
        $this->send();

        $this->assertSame('sent', Tenant::runAs($this->hotel, function () { return PmsOutbox::first()->status; }));
        $this->assertCount(1, $this->pms->events);
        $event = array_values($this->pms->events)[0];
        $this->assertSame(['room.housekeeping_status_changed', 'dirty', '0101'], [$event['type'], $event['data']['status'], $event['data']['room']['code']]);
    }

    public function test_every_request_of_grms_is_signed_with_its_credential_and_a_wrong_secret_is_refused()
    {
        $this->pms->secret = 'not-the-secret-of-the-hotel';
        Tenant::runAs($this->hotel, function () {
          $room = Room::find($this->rooms[101]->id);
          $room->roomStatus = 3;
          $room->save();
        });
        $this->send();

        $row = Tenant::runAs($this->hotel, function () { return PmsOutbox::first(); });
        $this->assertSame(['rejected', 'http_401'], [$row->status, $row->reason]);
        $this->assertSame(0, count($this->pms->events));
    }

    // ---------------------------------------------------------------- a whole stay

    public function test_a_whole_stay_ends_with_the_two_systems_agreeing()
    {
        // the PMS makes the reservation, the guest arrives, orders, leaves
        $this->reservation('9001', ['0101'], '2026-10-24', '2026-10-26');
        $this->assertSame(Booking::UPCOMING, $this->status('9001'));
        $this->pmsSend([$this->pmsEvent('stay.checked_in', ['reservation' => ['id' => '9001']])])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::ACTIVE, $this->status('9001'));
        $this->order($this->item(25))->assertJsonPath('result', 'success');
        $this->send();
        $this->assertSame(['posted'], $this->charges()->pluck('status')->all());

        // GRMS and the PMS compare their lists for today: no difference
        Artisan::call('pms:reconcile', ['hotel' => 'alpha']);
        $this->assertSame(0, Tenant::runAs($this->hotel, function () { return \App\Models\PmsDifference::count(); }));

        // the guest leaves (the PMS says so): the room is dirty at GRMS, and what the PMS said is not told back to it
        $this->pmsSend([$this->pmsEvent('stay.checked_out', ['reservation' => ['id' => '9001'], 'rooms' => [['room' => ['code' => '0101'], 'checked_out_at' => '2026-10-24T20:00:00+03:00']]])])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(Booking::CLOSED, $this->status('9001'));
        $this->assertSame(3, (int) $this->room(101)->roomStatus);
        $this->send();
        $this->assertSame([], array_column($this->pms->events, 'type'));

        // the housekeeper has cleaned the room: that is GRMS's to tell
        Tenant::runAs($this->hotel, function () {
          $room = Room::find($this->rooms[101]->id);
          $room->roomStatus = 1;
          $room->save();
        });
        $this->send();
        $this->assertSame(['room.housekeeping_status_changed'], array_column($this->pms->events, 'type'));
        $this->assertSame('clean', array_values($this->pms->events)[0]['data']['status']);
    }
}
