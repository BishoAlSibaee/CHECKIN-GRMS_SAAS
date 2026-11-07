<?php

namespace Tests\Feature;

use App\Jobs\SendPmsEvents;
use App\Models\PmsCredential;
use App\Models\PmsOutbox;
use App\Models\PmsRoomMap;
use App\Services\PmsSignature;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\SendsPmsEvents;
use Tests\TestCase;

/**
 * What GRMS sends to the PMS: the outbox, the signature, the answers, the delays (docs/pms-contract.md, sections 4 and 6).
 */
class PmsOutboxTest extends TestCase
{
    use RefreshDatabase, MakesHotels, SendsPmsEvents;

    private $hotel;
    private $rooms = [];
    private $outKey;
    private $outSecret;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-10-24 12:00:00', 'UTC'));
        $this->hotel = $this->makeHotel('alpha', ['timezone' => 'Asia/Riyadh']);
        $this->hotel->createDefaultSettings();
        foreach ([101, 102] as $number) {
          $this->rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $this->linkToPms($this->hotel, [101 => $this->rooms[101]]);   // the room 102 has no code at the PMS
        [$credential, $this->outSecret] = PmsCredential::issue($this->hotel, 'out');
        $this->outKey = $credential->key_id;
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--base-url' => 'https://pms.example.test/api/grms/v1']);
        DB::table('rooms')->update(['roomStatus' => 1]);
        Http::swap(new Factory());
        Http::fake(['pms.example.test/*' => Http::response(['results' => []], 202), '*' => Http::response(['ok' => true])]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function change(int $number, int $status)
    {
        Tenant::runAs($this->hotel, function () use ($number, $status) {
          $room = \App\Models\Room::find($this->rooms[$number]->id);
          $room->roomStatus = $status;
          $room->save();
        });
    }

    private function outbox()
    {
        return Tenant::runAs($this->hotel, function () { return PmsOutbox::orderBy('id')->get(); });
    }

    private function answerWith($handler)
    {
        Http::swap(new Factory());
        Http::fake(['pms.example.test/*' => $handler, '*' => Http::response(['ok' => true])]);
    }

    private function answerAccepted()
    {
        $this->answerWith(function (Request $request) {
          $ids = array_column(json_decode($request->body(), true)['events'], 'id');
          return Http::response(['results' => array_map(function ($id) { return ['id' => $id, 'status' => 'accepted']; }, $ids)], 202);
        });
    }

    public function test_a_room_that_becomes_dirty_is_told_to_the_pms_with_a_signed_request()
    {
        $this->answerAccepted();
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);   // the queue does this at once; the test has no commit to start it

        $row = $this->outbox()->first();
        $this->assertSame(['room.housekeeping_status_changed', 'sent', 'room', '0101'], [$row->type, $row->status, $row->entity_type, $row->entity_id]);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
          $event = json_decode($request->body(), true)['events'][0];
          $signed = PmsSignature::valid($this->outSecret, $request->header('X-Timestamp')[0], $request->body(), $request->header('X-Signature')[0]);
          return $request->url() === 'https://pms.example.test/api/grms/v1/events'
            && $request->header('X-Key-Id')[0] === $this->outKey && $signed
            && $event['type'] === 'room.housekeeping_status_changed' && $event['hotel'] === ['pms_id' => '17']
            && $event['data']['room'] === ['code' => '0101'] && $event['data']['status'] === 'dirty'
            && $event['data']['changed_at'] === '2026-10-24T15:00:00+03:00' && is_int($event['version']);
        });
    }

    public function test_the_statuses_of_a_room_are_the_ones_of_the_contract_and_an_occupied_room_is_not_sent()
    {
        Queue::fake();
        $this->change(101, 3);
        $this->change(101, 1);
        $this->change(101, 4);
        $this->change(101, 2);   // occupied: not a state of housekeeping

        $payloads = $this->outbox()->map(function ($row) { return json_decode($row->payload, true)['data']['status']; })->all();
        $this->assertSame(['dirty', 'clean', 'out_of_order'], $payloads);
    }

    public function test_a_room_the_pms_does_not_know_is_not_sent()
    {
        Queue::fake();
        $this->change(102, 3);
        $this->assertCount(0, $this->outbox());
    }

    public function test_the_mode_of_the_flow_decides_off_shadow_or_live()
    {
        Queue::fake();
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--housekeeping' => 'off']);
        $this->change(101, 3);
        $this->assertCount(0, $this->outbox());

        Artisan::call('pms:mode', ['hotel' => 'alpha', '--housekeeping' => 'shadow']);
        $this->change(101, 1);
        $this->assertSame(['shadow'], $this->outbox()->pluck('status')->all());
        Queue::assertNothingPushed();

        Artisan::call('pms:mode', ['hotel' => 'alpha', '--housekeeping' => 'live']);
        $this->change(101, 3);
        Queue::assertPushed(SendPmsEvents::class, 1);
        Http::assertNothingSent();
    }

    public function test_what_the_pms_told_is_not_told_back()
    {
        Queue::fake();
        $this->pmsSend([$this->pmsEvent('room.blocked', ['room' => ['code' => '0101'], 'reason' => 'leak'])])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame(4, (int) DB::table('rooms')->where('id', $this->rooms[101]->id)->value('roomStatus'));
        $this->assertCount(0, $this->outbox());
        // the same change made by GRMS itself is told
        $this->change(101, 1);
        $this->assertCount(1, $this->outbox());
    }

    public function test_a_newer_state_of_a_room_replaces_the_older_one_that_still_waits()
    {
        Queue::fake();
        $this->change(101, 3);
        $this->change(101, 1);

        $rows = $this->outbox();
        $this->assertSame(['superseded', 'pending'], $rows->pluck('status')->all());
        $this->assertGreaterThan($rows[0]->version, $rows[1]->version);
        Http::assertNothingSent();
    }

    public function test_the_answer_of_the_pms_decides_each_event()
    {
        Queue::fake();
        $this->change(101, 3);
        Tenant::runAs($this->hotel, function () {
          // three more rooms' worth of events: another entity each
          foreach (['0201', '0202', '0203'] as $code) {
            app(\App\Services\Pms\PmsOutboxService::class)->event('room.housekeeping_status_changed', 'housekeeping', 'room', $code, ['room' => ['code' => $code], 'status' => 'dirty', 'changed_at' => 'x']);
          }
        });
        $ids = $this->outbox()->pluck('event_id')->all();
        $this->answerWith(Http::response(['results' => [
          ['id' => $ids[0], 'status' => 'accepted'], ['id' => $ids[1], 'status' => 'duplicate'],
          ['id' => $ids[2], 'status' => 'rejected', 'reason' => 'unknown_room'],
          // nothing for the fourth
        ]], 202));

        Artisan::call('pms:send', ['hotel' => 'alpha']);

        $rows = $this->outbox();
        $this->assertSame(['sent', 'sent', 'rejected', 'pending'], $rows->pluck('status')->all());
        $this->assertSame('unknown_room', $rows[2]->reason);
        $this->assertSame(1, (int) $rows[3]->attempts);     // no answer for it: it tries again
        $this->assertSame('no_answer_for_the_event', $rows[3]->reason);
    }

    public function test_an_event_the_pms_could_not_take_is_tried_again_after_the_growing_delays_and_then_goes_to_the_review()
    {
        Queue::fake();
        $this->answerWith(Http::response('busy', 503));
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);

        $delays = [10, 60, 300, 1800, 7200, 21600];
        foreach ($delays as $i => $seconds) {
          $row = $this->outbox()->first();
          $this->assertSame(['pending', $i + 1, 'http_503'], [$row->status, (int) $row->attempts, $row->reason]);
          $this->assertEquals(now()->addSeconds($seconds)->timestamp, $row->next_attempt_at->timestamp);

          // before its time nothing is sent, at its time it is tried
          Artisan::call('pms:send', ['hotel' => 'alpha']);
          $this->assertSame($i + 1, (int) $this->outbox()->first()->attempts);
          Carbon::setTestNow(now()->addSeconds($seconds + 1));
          Artisan::call('pms:send', ['hotel' => 'alpha']);
        }
        $row = $this->outbox()->first();
        $this->assertSame(['review', 7, null], [$row->status, (int) $row->attempts, $row->next_attempt_at]);

        // somebody fixes the PMS and puts it back
        $this->answerAccepted();
        Artisan::call('pms:send', ['hotel' => 'alpha', '--retry' => true]);
        $this->assertSame('sent', $this->outbox()->first()->status);
    }

    public function test_a_failed_try_asks_the_queue_to_try_again_at_its_time()
    {
        Queue::fake();
        $this->answerWith(Http::response('busy', 503));
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);

        Queue::assertPushed(SendPmsEvents::class, function ($job) {
          return $job->delay !== null && Carbon::parse($job->delay)->timestamp === now()->addSeconds(10)->timestamp;
        });
    }

    public function test_a_connection_that_fails_is_a_failure_that_may_pass()
    {
        Queue::fake();
        $this->answerWith(function () { throw new \Illuminate\Http\Client\ConnectionException('timeout'); });
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);

        $row = $this->outbox()->first();
        $this->assertSame(['pending', 1], [$row->status, (int) $row->attempts]);
        $this->assertStringStartsWith('no_connection', $row->reason);
    }

    public function test_a_refusal_with_a_4xx_is_not_repeated_until_somebody_puts_it_back()
    {
        Queue::fake();
        $this->answerWith(Http::response(['status' => 'rejected', 'reason' => 'invalid_signature'], 401));
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);
        $this->assertSame(['rejected', 'http_401'], [$this->outbox()->first()->status, $this->outbox()->first()->reason]);

        Carbon::setTestNow(now()->addDay());
        Http::assertSentCount(1);
        Artisan::call('pms:send', ['hotel' => 'alpha']);
        Http::assertSentCount(1);

        // the credential is corrected at the PMS
        $this->answerAccepted();
        Artisan::call('pms:send', ['hotel' => 'alpha', '--retry' => true]);
        $this->assertSame('sent', $this->outbox()->first()->status);
    }

    public function test_without_an_out_credential_or_an_address_nothing_is_sent_and_nothing_is_lost()
    {
        Queue::fake();
        PmsCredential::where('direction', 'out')->update(['active' => false]);
        $this->change(101, 3);
        Artisan::call('pms:send', ['hotel' => 'alpha']);
        Http::assertNothingSent();
        $this->assertSame(['pending', 0], [$this->outbox()->first()->status, (int) $this->outbox()->first()->attempts]);

        PmsCredential::where('direction', 'out')->update(['active' => true]);
        $this->answerAccepted();
        Artisan::call('pms:send', ['hotel' => 'alpha']);
        $this->assertSame('sent', $this->outbox()->first()->status);
    }

    public function test_the_events_of_a_hotel_are_sent_to_its_own_pms_only()
    {
        $beta = $this->makeHotel('beta');
        Queue::fake();
        $this->change(101, 3);
        Tenant::runAs($beta, function () {
          $this->assertSame(0, PmsOutbox::count());
        });
        $this->assertCount(1, $this->outbox());
    }
}
