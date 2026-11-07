<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsEvent;
use App\Models\PmsOutbox;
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
 * What needs a person in the link with the PMS: the list and the decisions of the reception.
 */
class PmsReviewTest extends TestCase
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
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
        foreach ([101, 102] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToSimulatedPms($this->hotel, [101 => $this->rooms[101]]);   // 102 has no code yet
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function review(string $token = 'RECEPTION')
    {
        return $this->getJson('/api/reservations/getPmsReview?my_token='.$token, ['X-Hotel' => 'alpha']);
    }

    private function decide(string $kind, int $id, string $action, array $extra = [], string $token = 'RECEPTION')
    {
        return $this->postJson('/api/reservations/reviewPmsItem', ['kind' => $kind, 'id' => $id, 'action' => $action, 'my_token' => $token] + $extra, ['X-Hotel' => 'alpha']);
    }

    private function inHotel(callable $work)
    {
        return Tenant::runAs($this->hotel, $work);
    }

    public function test_the_list_holds_the_four_kinds_of_things_that_wait_for_a_decision_and_only_those()
    {
        Queue::fake();
        // an event of the PMS that was refused (room 0102 is not linked)
        $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation(['rooms' => [['room' => ['code' => '0102']]]])])])->assertJsonPath('results.0.reason', 'unknown_room');
        $this->inHotel(function () {
          PmsOutbox::create(['event_id' => 'o1', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '0101', 'version' => 1, 'payload' => '{}', 'status' => 'review', 'attempts' => 7, 'reason' => 'http_503']);
          PmsOutbox::create(['event_id' => 'o2', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '0101', 'version' => 2, 'payload' => '{}', 'status' => 'sent']);
          PmsCharge::create(['charge_id' => 'c1', 'source_type' => 'restaurant_order', 'source_id' => 1, 'booking_id' => 1, 'department' => 'restaurant', 'payload' => '{}', 'status' => 'rejected', 'reason' => 'guest_checked_out']);
          PmsCharge::create(['charge_id' => 'c2', 'source_type' => 'restaurant_order', 'source_id' => 2, 'booking_id' => 1, 'department' => 'restaurant', 'payload' => '{}', 'status' => 'posted']);
          PmsDifference::create(['day' => '2026-10-24', 'kind' => 'dates_differ', 'reference' => '9001', 'detail' => 'x']);
          PmsDifference::create(['day' => '2026-10-24', 'kind' => 'rooms_differ', 'reference' => '9002', 'detail' => 'y', 'resolved' => true]);
        });

        $answer = $this->review()->assertOk();
        $this->assertTrue($answer->json('linked'));
        $this->assertSame(['unknown_room'], array_column($answer->json('incoming'), 'reason'));
        $this->assertSame(['review'], array_column($answer->json('outgoing'), 'status'));
        $this->assertSame(['c1'], array_column($answer->json('charges'), 'charge_id'));
        $this->assertSame(['9001'], array_column($answer->json('differences'), 'reference'));
    }

    public function test_only_reception_sees_and_decides()
    {
        $this->review('CLEANER')->assertStatus(403);
        $this->getJson('/api/reservations/getPmsReview', ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->decide('difference', 1, 'resolve', [], 'CLEANER')->assertStatus(403);
    }

    public function test_a_refused_event_is_applied_again_after_the_room_is_linked()
    {
        Queue::fake();
        $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation(['rooms' => [['room' => ['code' => '0102']]]])], 1, 'e1')])->assertJsonPath('results.0.reason', 'unknown_room');
        $id = $this->inHotel(function () { return PmsEvent::where('event_id', 'e1')->value('id'); });

        $this->decide('event', $id, 'reapply')->assertJsonPath('result', 'failed');   // the room is still not linked

        $this->inHotel(function () { PmsRoomMap::create(['code' => '0102', 'room_id' => $this->rooms[102]->id]); });
        $this->decide('event', $id, 'reapply')->assertJsonPath('result', 'success');

        $this->assertSame(Booking::UPCOMING, (int) DB::table('bookings')->where('external_id', '9001')->value('Status'));
        $this->assertSame('dismissed', $this->inHotel(function () use ($id) { return PmsEvent::find($id)->status; }));
        $this->assertCount(0, $this->review()->json('incoming'));
    }

    public function test_a_refused_event_can_be_dismissed()
    {
        $this->pmsSend([$this->pmsEvent('reservation.created', ['reservation' => $this->pmsReservation(['rooms' => [['room' => ['code' => '0102']]]])], 1, 'e1')]);
        $id = $this->inHotel(function () { return PmsEvent::where('event_id', 'e1')->value('id'); });
        $this->decide('event', $id, 'dismiss')->assertJsonPath('result', 'success');
        $this->assertCount(0, $this->review()->json('incoming'));
        $this->decide('event', $id, 'dismiss')->assertJsonPath('result', 'failed');
    }

    public function test_an_event_that_could_not_be_sent_is_put_back_or_dismissed()
    {
        Queue::fake();
        $a = $this->inHotel(function () { return PmsOutbox::create(['event_id' => 'o1', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '0101', 'version' => 1, 'payload' => '{}', 'status' => 'review', 'attempts' => 7])->id; });
        $b = $this->inHotel(function () { return PmsOutbox::create(['event_id' => 'o2', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '0102', 'version' => 1, 'payload' => '{}', 'status' => 'rejected'])->id; });

        $this->decide('outbox', $a, 'retry')->assertJsonPath('result', 'success');
        $this->decide('outbox', $b, 'dismiss')->assertJsonPath('result', 'success');

        $rows = $this->inHotel(function () { return PmsOutbox::orderBy('id')->get(); });
        $this->assertSame(['pending', 'dismissed'], $rows->pluck('status')->all());
        $this->assertSame(0, (int) $rows[0]->attempts);
        Queue::assertPushed(\App\Jobs\SendPmsEvents::class);
        $this->decide('outbox', $a, 'dismiss')->assertJsonPath('result', 'failed');   // it is not waiting for a decision any more
    }

    private function charge(string $status = 'rejected'): int
    {
        return $this->inHotel(function () use ($status) {
          return PmsCharge::create(['charge_id' => 'c'.PmsCharge::count(), 'source_type' => 'restaurant_order', 'source_id' => PmsCharge::count() + 1, 'booking_id' => 1, 'department' => 'restaurant',
            'payload' => json_encode(['room' => ['code' => '0101'], 'total' => ['amount' => 100, 'currency' => 'SAR']]), 'status' => $status, 'reason' => 'room_mismatch'])->id;
        });
    }

    public function test_the_reception_decides_for_a_charge_the_pms_refused()
    {
        Queue::fake();
        $retry = $this->charge();
        $manual = $this->charge();
        $cancel = $this->charge();
        $this->decide('charge', $retry, 'retry')->assertJsonPath('result', 'success');
        $this->decide('charge', $manual, 'manual')->assertJsonPath('result', 'success');
        $this->decide('charge', $cancel, 'cancel')->assertJsonPath('result', 'success');

        $statuses = $this->inHotel(function () { return PmsCharge::orderBy('id')->pluck('status')->all(); });
        $this->assertSame(['pending', 'manual', 'cancelled'], $statuses);
        $this->assertCount(0, $this->review()->json('charges'));
    }

    public function test_a_charge_can_be_moved_to_another_room_of_the_guest()
    {
        Queue::fake();
        $this->inHotel(function () { PmsRoomMap::create(['code' => '0102', 'room_id' => $this->rooms[102]->id]); });
        $id = $this->charge();

        $this->decide('charge', $id, 'move', ['room_number' => 999])->assertJsonPath('result', 'failed');
        $this->decide('charge', $id, 'move', ['room_number' => 102])->assertJsonPath('result', 'success');

        $charge = $this->inHotel(function () use ($id) { return PmsCharge::find($id); });
        $this->assertSame('pending', $charge->status);
        $this->assertSame(['code' => '0102'], json_decode($charge->payload, true)['room']);
    }

    public function test_a_difference_is_solved_by_the_reception()
    {
        $id = $this->inHotel(function () { return PmsDifference::create(['day' => '2026-10-24', 'kind' => 'dates_differ', 'reference' => '9001', 'detail' => 'x'])->id; });
        $this->decide('difference', $id, 'resolve')->assertJsonPath('result', 'success');
        $this->assertCount(0, $this->review()->json('differences'));
        $this->decide('difference', $id, 'explode')->assertJsonPath('result', 'failed');
        $this->decide('difference', 9999, 'resolve')->assertJsonPath('result', 'failed');
    }

    public function test_a_hotel_sees_only_its_own_review()
    {
        $beta = $this->makeHotel('beta');
        $this->makeStaff($beta, 'BETA', 1001, 'Reception');
        $this->charge();

        $this->assertCount(1, $this->review()->json('charges'));
        $this->assertCount(0, $this->getJson('/api/reservations/getPmsReview?my_token=BETA', ['X-Hotel' => 'beta'])->json('charges'));
        $this->assertFalse($this->getJson('/api/reservations/getPmsReview?my_token=BETA', ['X-Hotel' => 'beta'])->json('linked'));
    }
}
