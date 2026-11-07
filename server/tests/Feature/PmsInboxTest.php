<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\PmsCredential;
use App\Models\PmsEvent;
use App\Models\PmsSetting;
use App\Services\Pms\PmsEventHandler;
use App\Services\PmsSignature;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * A handler that only writes down what it was given (the real ones come with the flows).
 */
class RecordingPmsHandler implements PmsEventHandler
{
    public static $applied = [];
    public static $answer = ['status' => 'accepted'];
    public static $explode = false;

    public function types(): array
    {
        return ['reservation.created', 'reservation.updated', 'reservation.cancelled', 'guest.updated', 'room.blocked', 'stay.checked_in'];
    }

    public function apply(array $event): array
    {
        if (self::$explode) {
          throw new \RuntimeException('the database is busy');
        }
        self::$applied[] = $event['id'];
        return self::$answer;
    }
}

/**
 * The events of a PMS: the envelope, repeats, old versions, the modes of the flows (docs/pms-contract.md, sections 4 and 8).
 */
class PmsInboxTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $keys = [];

    protected function setUp(): void
    {
        parent::setUp();
        RecordingPmsHandler::$applied = [];
        RecordingPmsHandler::$answer = ['status' => 'accepted'];
        RecordingPmsHandler::$explode = false;
        config(['pms.handlers' => [RecordingPmsHandler::class]]);
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
        foreach ([$this->alpha, $this->beta] as $hotel) {
          [$credential, $secret] = PmsCredential::issue($hotel, 'in');
          $this->keys[$hotel->slug] = [$credential->key_id, $secret];
        }
        $this->mode('alpha', ['--protocol' => 'v1', '--pms-id' => '17', '--reservations' => 'live', '--stays' => 'live', '--housekeeping' => 'live']);
        $this->mode('beta', ['--protocol' => 'v1', '--reservations' => 'live']);
    }

    private function mode(string $hotel, array $options)
    {
        Artisan::call('pms:mode', ['hotel' => $hotel] + $options);
    }

    private function event(string $id, string $type = 'reservation.created', int $version = 1, string $reservation = '9001', array $override = []): array
    {
        $data = ['reservation' => ['id' => $reservation]];
        if ($type === 'guest.updated') {
          $data = ['guest' => ['id' => $reservation]];
        } elseif ($type === 'room.blocked') {
          $data = ['room' => ['code' => $reservation], 'reason' => 'leak'];
        }
        return array_merge(['id' => $id, 'type' => $type, 'version' => $version, 'occurred_at' => '2026-10-21T14:05:00+03:00', 'hotel' => ['pms_id' => '17'], 'data' => $data], $override);
    }

    private function send(array $events, string $hotel = 'alpha', ?array $payload = null)
    {
        $body = json_encode($payload ?? ['events' => $events]);
        [$keyId, $secret] = $this->keys[$hotel];
        $server = [];
        foreach (PmsSignature::headers($keyId, $secret, $body) as $name => $value) {
          $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        $server['CONTENT_TYPE'] = 'application/json';
        return $this->call('POST', '/api/pms/v1/events', [], [], [], $server, $body);
    }

    public function test_an_accepted_event_is_applied_once_and_a_repeat_is_a_duplicate()
    {
        $this->send([$this->event('e1')])->assertStatus(202)->assertJsonPath('results.0.status', 'accepted');
        $this->send([$this->event('e1')])->assertStatus(202)->assertJsonPath('results.0.status', 'duplicate');

        $this->assertSame(['e1'], RecordingPmsHandler::$applied);
        $this->assertSame(1, Tenant::runAs($this->alpha, function () { return PmsEvent::count(); }));
    }

    public function test_an_event_with_an_old_or_the_same_version_is_stale_and_a_newer_one_is_applied()
    {
        $this->send([$this->event('e1', 'reservation.updated', 5)])->assertJsonPath('results.0.status', 'accepted');
        $this->send([$this->event('e2', 'reservation.updated', 4)])->assertJsonPath('results.0.status', 'stale');
        $this->send([$this->event('e3', 'reservation.updated', 5)])->assertJsonPath('results.0.status', 'stale');
        $this->send([$this->event('e4', 'reservation.updated', 6)])->assertJsonPath('results.0.status', 'accepted');
        // another reservation has its own version
        $this->send([$this->event('e5', 'reservation.updated', 1, '9002')])->assertJsonPath('results.0.status', 'accepted');

        $this->assertSame(['e1', 'e4', 'e5'], RecordingPmsHandler::$applied);
    }

    public function test_a_cancellation_that_arrives_before_the_creation_makes_the_creation_stale()
    {
        $this->send([$this->event('c2', 'reservation.cancelled', 2)])->assertJsonPath('results.0.status', 'accepted');
        $this->send([$this->event('c1', 'reservation.created', 1)])->assertJsonPath('results.0.status', 'stale');
        $this->assertSame(['c2'], RecordingPmsHandler::$applied);
    }

    public function test_a_batch_is_answered_event_by_event_in_order()
    {
        $answer = $this->send([$this->event('b1'), $this->event('b1'), $this->event('b2', 'reservation.updated', 1, '9002'), $this->event('b3', 'reservation.updated', 0)])->assertStatus(202);

        $this->assertSame(['accepted', 'duplicate', 'accepted', 'stale'], array_column($answer->json('results'), 'status'));
        $this->assertSame(['b1', 'b1', 'b2', 'b3'], array_column($answer->json('results'), 'id'));
    }

    public function test_a_bad_event_is_refused_with_its_reason_and_the_others_still_go_through()
    {
        $bad = $this->event('x1');
        unset($bad['version']);
        $answer = $this->send([
          $bad,
          $this->event('x2', 'reservation.exploded'),
          $this->event('x3', 'reservation.created', 1, '9001', ['hotel' => ['pms_id' => '99']]),
          $this->event('x4', 'reservation.created', 1, '9001', ['data' => ['reservation' => []]]),
          $this->event('x5'),
        ])->assertStatus(202);

        $this->assertSame(
          [['x1', 'rejected', 'invalid_value'], ['x2', 'rejected', 'unsupported_type'], ['x3', 'rejected', 'hotel_mismatch'], ['x4', 'rejected', 'invalid_value'], ['x5', 'accepted', null]],
          array_map(function ($r) { return [$r['id'], $r['status'], $r['reason'] ?? null]; }, $answer->json('results'))
        );
    }

    public function test_the_request_itself_must_be_a_list_of_one_to_fifty_events()
    {
        $this->send([])->assertStatus(422);
        $this->send([], 'alpha', ['something' => 1])->assertStatus(422);
        $many = [];
        for ($i = 0; $i < 51; $i++) {
          $many[] = $this->event('m'.$i, 'reservation.updated', 1, (string) (9000 + $i));
        }
        $this->send($many)->assertStatus(422);
        $this->send(array_slice($many, 0, 50))->assertStatus(202);
    }

    public function test_the_mode_of_a_flow_decides_off_shadow_or_live()
    {
        $this->mode('alpha', ['--stays' => 'off', '--housekeeping' => 'shadow']);

        // off: refused, nothing is kept
        $this->send([$this->event('s1', 'stay.checked_in')])->assertJsonPath('results.0.reason', 'flow_off');
        // shadow: answered as received, kept, but nothing changes and no version is remembered
        $this->send([$this->event('h1', 'room.blocked', 3, '0107')])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame([], RecordingPmsHandler::$applied);
        $this->assertSame('shadow', Tenant::runAs($this->alpha, function () { return PmsEvent::where('event_id', 'h1')->value('status'); }));
        // the flow goes live: the same version is accepted (it was never applied)
        $this->mode('alpha', ['--housekeeping' => 'live']);
        $this->send([$this->event('h2', 'room.blocked', 3, '0107')])->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(['h2'], RecordingPmsHandler::$applied);
    }

    public function test_a_hotel_on_the_first_link_answers_409_and_the_flow_that_was_never_set_is_off()
    {
        $this->mode('alpha', ['--protocol' => 'legacy']);
        $this->send([$this->event('l1')])->assertStatus(409)->assertJsonPath('reason', 'other_protocol');

        $this->mode('alpha', ['--protocol' => 'v1']);
        $this->mode('beta', ['--stays' => 'off']);
        $this->send([$this->event('l2', 'stay.checked_in')], 'beta')->assertJsonPath('results.0.reason', 'flow_off');
    }

    public function test_a_refused_event_does_not_remember_its_version_and_can_be_sent_again_with_a_new_id()
    {
        RecordingPmsHandler::$answer = ['status' => 'rejected', 'reason' => 'unknown_room'];
        $this->send([$this->event('r1', 'reservation.created', 1)])->assertJsonPath('results.0.status', 'rejected')->assertJsonPath('results.0.reason', 'unknown_room');
        $this->assertSame('unknown_room', Tenant::runAs($this->alpha, function () { return PmsEvent::where('event_id', 'r1')->value('reason'); }));

        // the manager maps the room; the PMS sends it again (a new id, the same version)
        RecordingPmsHandler::$answer = ['status' => 'accepted'];
        $this->send([$this->event('r2', 'reservation.created', 1)])->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_a_failure_of_the_server_is_not_an_answer_and_nothing_is_kept_so_the_same_event_can_be_sent_again()
    {
        RecordingPmsHandler::$explode = true;
        $this->withoutExceptionHandling();
        try {
          $this->send([$this->event('f1')]);
          $this->fail('the exception should have come out');
        } catch (\RuntimeException $e) {
          $this->assertSame('the database is busy', $e->getMessage());
        }
        $this->assertSame(0, Tenant::runAs($this->alpha, function () { return PmsEvent::count(); }));

        RecordingPmsHandler::$explode = false;
        $this->send([$this->event('f1')])->assertJsonPath('results.0.status', 'accepted');
    }

    public function test_the_events_of_a_hotel_are_its_own()
    {
        $this->send([$this->event('same')], 'alpha')->assertJsonPath('results.0.status', 'accepted');
        // the same event id and reservation id at another hotel are another event
        $this->send([$this->event('same')], 'beta')->assertJsonPath('results.0.status', 'accepted');
        $this->assertSame(1, Tenant::runAs($this->alpha, function () { return PmsEvent::count(); }));
        $this->assertSame(1, Tenant::runAs($this->beta, function () { return PmsEvent::count(); }));
    }

    public function test_the_mode_command_shows_and_changes_the_link_of_a_hotel()
    {
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--charges' => 'shadow']);
        $this->assertStringContainsString('charges      shadow', Artisan::output());
        $this->assertSame(1, Artisan::call('pms:mode', ['hotel' => 'alpha', '--reservations' => 'sometimes']));
        $this->assertSame(1, Artisan::call('pms:mode', ['hotel' => 'alpha', '--protocol' => 'v2']));
        $this->assertSame(1, Artisan::call('pms:mode', ['hotel' => 'nobody']));
        $this->assertSame('live', Tenant::runAs($this->alpha, function () { return PmsSetting::first()->reservations; }));
    }
}
