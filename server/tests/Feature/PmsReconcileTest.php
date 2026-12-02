<?php

namespace Tests\Feature;

use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsSetting;
use App\Services\PmsSignature;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\TalksToSimulatedPms;
use Tests\TestCase;

/**
 * The nightly comparison of the two systems (docs/pms-contract.md, section 7).
 */
class PmsReconcileTest extends TestCase
{
    use RefreshDatabase, MakesHotels, TalksToSimulatedPms;

    private $hotel;
    private $rooms = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:00:00', 'UTC'));   // 15:00 in Riyadh
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102, 103] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToSimulatedPms($this->hotel, $this->rooms);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // the same reservation at both sides
    private function both(string $id, string $code, string $in = '2026-10-24', string $out = '2026-10-27', array $codes = null)
    {
        $reservation = $this->pmsReservation(['id' => $id, 'check_in_date' => $in, 'check_out_date' => $out, 'rooms' => array_map(function ($c) { return ['room' => ['code' => $c]]; }, $codes ?? [$code])]);
        $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $reservation])])->assertJsonPath('results.0.status', 'accepted');
        $this->pms->reservations[$id] = ['id' => $id, 'check_in_date' => $in, 'check_out_date' => $out, 'rooms' => $codes ?? [$code]];
    }

    private function differences()
    {
        return Tenant::runAs($this->hotel, function () { return PmsDifference::orderBy('id')->get(); });
    }

    private function reconcile(array $options = [])
    {
        return Artisan::call('pms:reconcile', ['hotel' => 'alpha'] + $options);
    }

    public function test_when_both_agree_there_is_no_difference()
    {
        $this->both('9001', '0101');
        $this->both('9002', '0102', '2026-10-20', '2026-10-25');

        $this->assertSame(0, $this->reconcile());
        $this->assertSame('2026-10-24', Tenant::runAs($this->hotel, function () { return substr(PmsSetting::first()->last_reconciled_on, 0, 10); }));
        $this->assertCount(0, $this->differences());
    }

    public function test_a_reservation_that_one_side_does_not_have_is_written()
    {
        $this->both('9001', '0101');
        unset($this->pms->reservations['9001']);                                   // GRMS has it, the PMS does not
        $this->pms->reservations['9050'] = ['id' => '9050', 'check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-26', 'rooms' => ['0102']];   // the PMS has it, GRMS does not

        $this->reconcile();

        $found = $this->differences()->map(function ($d) { return $d->kind.':'.$d->reference; })->sort()->values()->all();
        $this->assertSame(['reservation_missing_in_grms:9050', 'reservation_missing_in_pms:9001'], $found);
    }

    public function test_different_dates_or_different_rooms_are_written_with_what_each_side_says()
    {
        $this->both('9001', '0101', '2026-10-24', '2026-10-27');
        $this->both('9002', '0102', '2026-10-24', '2026-10-27');
        $this->pms->reservations['9001']['check_out_date'] = '2026-10-28';
        $this->pms->reservations['9002']['rooms'] = ['0103'];

        $this->reconcile();

        $byKind = $this->differences()->keyBy('kind');
        $this->assertSame('9001', $byKind['dates_differ']->reference);
        $this->assertStringContainsString('PMS 2026-10-24 to 2026-10-28, GRMS 2026-10-24 to 2026-10-27', $byKind['dates_differ']->detail);
        $this->assertSame('9002', $byKind['rooms_differ']->reference);
        $this->assertStringContainsString('PMS rooms 0103, GRMS rooms 0102', $byKind['rooms_differ']->detail);
    }

    public function test_the_charges_of_the_day_are_compared_by_charge_id_and_total_and_nothing_is_corrected()
    {
        $this->both('9001', '0101');
        $mine = ['same' => 4000, 'amount' => 5000, 'lost' => 1000];
        Tenant::runAs($this->hotel, function () use ($mine) {
          $booking = \App\Models\Booking::first();
          $n = 0;
          foreach ($mine as $id => $amount) {
            PmsCharge::create(['charge_id' => $id, 'source_type' => 'restaurant_order', 'source_id' => ++$n, 'booking_id' => $booking->id, 'department' => 'restaurant',
              'payload' => json_encode(['total' => ['amount' => $amount, 'currency' => 'SAR']]), 'status' => 'posted', 'posted_at' => now()]);
          }
        });
        $this->pms->postedCharges = [
          'same' => ['charge_id' => 'same', 'reservation_id' => '9001', 'total' => ['amount' => 4000, 'currency' => 'SAR']],
          'amount' => ['charge_id' => 'amount', 'reservation_id' => '9001', 'total' => ['amount' => 5500, 'currency' => 'SAR']],
          'theirs' => ['charge_id' => 'theirs', 'reservation_id' => '9001', 'total' => ['amount' => 700, 'currency' => 'SAR']],
        ];

        $this->reconcile();

        $found = $this->differences()->map(function ($d) { return $d->kind.':'.$d->reference; })->sort()->values()->all();
        $this->assertSame(['amount_differs:amount', 'charge_missing_in_grms:theirs', 'charge_missing_in_pms:lost'], $found);
        // nothing was changed by the comparison
        $this->assertSame(3, Tenant::runAs($this->hotel, function () { return PmsCharge::where('status', 'posted')->count(); }));
    }

    public function test_a_difference_that_is_gone_is_marked_solved_and_the_same_one_is_not_written_twice()
    {
        $this->both('9001', '0101');
        $this->pms->reservations['9001']['check_out_date'] = '2026-10-29';
        $this->reconcile();
        $this->reconcile();
        $this->assertCount(1, $this->differences());
        $this->assertFalse((bool) $this->differences()->first()->resolved);

        $this->pms->reservations['9001']['check_out_date'] = '2026-10-27';
        $this->reconcile();
        $this->assertTrue((bool) $this->differences()->first()->resolved);
    }

    public function test_a_hotel_that_is_linked_is_compared_once_a_day_after_three_in_the_morning_of_the_hotel()
    {
        $this->both('9001', '0101');
        // 02:00 in Riyadh: not yet
        Carbon::setTestNow(Carbon::parse('2026-10-23 23:00:00', 'UTC'));
        $this->assertSame([], $this->pms->requests ? array_values(array_filter($this->pms->requests, function ($r) { return $r[1] === '/reconcile'; })) : []);
        Artisan::call('pms:reconcile', ['--due' => true]);
        $this->assertCount(0, array_filter($this->pms->requests, function ($r) { return $r[1] === '/reconcile'; }));

        // 03:30
        Carbon::setTestNow(Carbon::parse('2026-10-24 00:30:00', 'UTC'));
        Artisan::call('pms:reconcile', ['--due' => true]);
        $this->assertCount(1, array_filter($this->pms->requests, function ($r) { return $r[1] === '/reconcile'; }));
        // the next hour: it was made today already
        Carbon::setTestNow(Carbon::parse('2026-10-24 01:30:00', 'UTC'));
        Artisan::call('pms:reconcile', ['--due' => true]);
        $this->assertCount(1, array_filter($this->pms->requests, function ($r) { return $r[1] === '/reconcile'; }));
        // tomorrow
        Carbon::setTestNow(Carbon::parse('2026-10-25 01:00:00', 'UTC'));
        Artisan::call('pms:reconcile', ['--due' => true]);
        $this->assertCount(2, array_filter($this->pms->requests, function ($r) { return $r[1] === '/reconcile'; }));
    }

    public function test_a_pms_that_does_not_answer_is_an_error_not_a_difference()
    {
        $this->both('9001', '0101');
        $this->pms->failNext(503);

        $this->assertSame(1, $this->reconcile());
        $this->assertCount(0, $this->differences());
    }

    public function test_the_pms_can_ask_what_grms_has_for_a_day_with_a_signed_request()
    {
        $this->both('9001', '0101');
        $this->both('9002', '0102', '2026-10-28', '2026-10-30');
        Tenant::runAs($this->hotel, function () {
          \App\Models\Booking::where('external_id', '9001')->update(['Status' => 1]);
        });

        $path = '/api/pms/v1/reconcile?date=2026-10-25';
        $server = [];
        foreach (PmsSignature::headers($this->pmsKey, $this->pmsSecret, '') as $name => $value) {
          $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        $answer = $this->call('GET', $path, [], [], [], $server)->assertOk();

        $this->assertSame('2026-10-25', $answer->json('date'));
        $this->assertSame([['id' => '9001', 'check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-27', 'rooms' => ['0101']]], $answer->json('reservations'));
        $this->call('GET', '/api/pms/v1/reconcile', [], [], [], $server)->assertStatus(422);
        $this->call('GET', $path)->assertStatus(401);
    }

    // the rooms of GRMS get these states: 101 clean, 102 occupied, 103 dirty
    private function setRoomStates(): void
    {
        Tenant::runAs($this->hotel, function () {
          foreach ([101 => 1, 102 => 2, 103 => 3] as $number => $status) {
            $room = \App\Models\Room::where('RoomNumber', $number)->first();
            $room->roomStatus = $status;
            $room->save();
          }
        });
    }

    private function roomDifferences(): array
    {
        return $this->differences()->filter(function ($d) { return strpos($d->kind, 'room_') === 0; })->map(function ($d) { return $d->kind.':'.$d->reference.':'.$d->detail; })->sort()->values()->all();
    }

    public function test_the_state_of_the_rooms_is_compared_for_today_and_inspected_counts_as_clean()
    {
        $this->setRoomStates();
        $this->pms->roomStates = ['0101' => 'inspected', '0102' => 'occupied', '0103' => 'dirty'];

        $this->assertSame(0, $this->reconcile());
        $this->assertSame([], $this->roomDifferences());
    }

    public function test_a_room_with_another_state_or_missing_on_one_side_is_written()
    {
        $this->setRoomStates();
        $this->pms->roomStates = ['0101' => 'dirty', '0102' => 'occupied', '0199' => 'clean'];   // 101 differs, 103 is missing at the PMS, 0199 is not linked in GRMS

        $this->reconcile();

        $this->assertSame([
          'room_missing_in_grms:0199:The PMS lists the room, GRMS has no room linked to this code.',
          'room_missing_in_pms:0103:GRMS lists the room, the PMS does not.',
          'room_status_differs:0101:PMS dirty, GRMS clean',
        ], $this->roomDifferences());

        // after the catch-up (the PMS takes the state of GRMS) the differences are marked solved
        $this->pms->roomStates = ['0101' => 'clean', '0102' => 'occupied', '0103' => 'dirty'];
        $this->reconcile();
        $this->assertCount(3, $this->differences());
        $this->assertCount(0, $this->differences()->where('resolved', false));
    }

    public function test_a_pms_that_sends_no_rooms_and_another_day_are_not_compared_for_rooms()
    {
        $this->setRoomStates();
        $this->pms->roomStates = null;
        $this->assertSame(0, $this->reconcile());
        $this->assertSame([], $this->roomDifferences());

        $this->pms->roomStates = ['0101' => 'dirty'];   // wrong, but yesterday has no state of rooms (and the simulator gives none for it)
        $this->reconcile(['--date' => '2026-10-23']);
        $this->assertSame([], $this->roomDifferences());
    }

    public function test_grms_answers_the_state_of_its_linked_rooms_only_for_today()
    {
        $this->setRoomStates();
        $today = Tenant::runAs($this->hotel, function () { return app(\App\Services\Pms\PmsReconciler::class)->ours('2026-10-24'); });
        $this->assertSame([['code' => '0101', 'status' => 'clean'], ['code' => '0102', 'status' => 'occupied'], ['code' => '0103', 'status' => 'dirty']], $today['rooms']);
        $other = Tenant::runAs($this->hotel, function () { return app(\App\Services\Pms\PmsReconciler::class)->ours('2026-10-23'); });
        $this->assertArrayNotHasKey('rooms', $other);
    }
}
