<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\HotelIntegration;
use App\Models\HotelMetric;
use App\Models\PmsCredential;
use App\Models\PmsSetting;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The hotels in the administration dashboard: the numbers of each day, what needs attention, adding and stopping a hotel, the link with a PMS.
 */
class AdminHotelsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-10-22 12:00:00', 'UTC'));   // 15:00 in Riyadh
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace', 'timezone' => 'Asia/Riyadh']);
        $this->alpha->createDefaultSettings();
        $this->beta = $this->makeHotel('beta', ['name' => 'Beta Inn']);
        $this->beta->createDefaultSettings();
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'Owner', '--password' => 'a-long-password-1']);
        $this->token = $this->postJson('/api/admin/login', ['email' => 'owner@example.test', 'password' => 'a-long-password-1'])->json('token');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(string $method, string $path, array $data = [])
    {
        // the header goes with this request only (withHeaders would stay on the next requests of the test)
        return $this->json($method, '/api/admin/'.$path, $data, ['Authorization' => 'Bearer '.$this->token]);
    }

    private function metric(Hotel $hotel)
    {
        return HotelMetric::where('hotel_id', $hotel->id)->orderByDesc('day')->first();
    }

    // ---------------------------------------------------------------- the numbers

    public function test_the_collector_counts_the_day_of_each_hotel_in_its_own_table()
    {
        foreach ([101, 102, 103] as $number) {
          $this->makeRoom($this->alpha, $number);
        }
        $this->makeRoom($this->beta, 101);
        DB::table('rooms')->where('RoomNumber', 102)->where('hotel', $this->alpha->id)->update(['roomStatus' => 2, 'online' => 1]);
        DB::table('rooms')->where('RoomNumber', 103)->where('hotel', $this->alpha->id)->update(['roomStatus' => 4]);

        Artisan::call('metrics:collect');

        $a = $this->metric($this->alpha);
        $this->assertSame(['2026-10-22', 3, 1, 1, 1], [substr($a->day, 0, 10), (int) $a->rooms_total, (int) $a->rooms_occupied, (int) $a->rooms_out_of_service, (int) $a->tablets_online]);
        $this->assertSame(1, (int) $this->metric($this->beta)->rooms_total);
        $this->assertNotNull($a->collected_at);
    }

    public function test_the_day_is_the_day_of_the_hotel_and_a_second_run_writes_the_same_row()
    {
        // 23:30 in the server's UTC on the 22nd is 02:30 on the 23rd in Riyadh
        Carbon::setTestNow(Carbon::parse('2026-10-22 23:30:00', 'UTC'));
        Artisan::call('metrics:collect', ['hotel' => 'alpha']);
        Artisan::call('metrics:collect', ['hotel' => 'alpha']);

        $this->assertSame(1, HotelMetric::where('hotel_id', $this->alpha->id)->count());
        $this->assertSame('2026-10-23', substr($this->metric($this->alpha)->day, 0, 10));
    }

    public function test_what_happened_today_is_counted_by_the_day_of_the_hotel_and_the_pms_numbers_are_there()
    {
        $client = $this->makeClient($this->alpha, '0500000001');
        Tenant::runAs($this->alpha, function () use ($client) {
          foreach ([['2026-10-22 10:00:00'], ['2026-10-22 10:30:00'], ['2026-10-20 10:00:00']] as [$at]) {
            DB::table('bookings')->insert(['Hotel' => $this->alpha->id, 'RoomNumber' => 101, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '', 'AddRoomId' => '0',
              'StartDate' => '2026-10-22', 'Nights' => 1, 'EndDate' => '2026-10-23', 'BuildingNo' => 1, 'Floor' => 1, 'ClientFirstName' => 'A', 'ClientLastName' => 'B', 'IdType' => 'ID', 'IdNumber' => '1',
              'MobileNumber' => '0500000001', 'Email' => '', 'Rating' => 0, 'password' => '', 'GuestControl' => 0, 'created_at' => $at, 'updated_at' => $at]);
          }
          DB::table('pms_events')->insert([
            ['hotel_id' => $this->alpha->id, 'event_id' => 'e1', 'type' => 'reservation.created', 'version' => 1, 'status' => 'accepted', 'reason' => null, 'payload' => '{}', 'received_at' => '2026-10-22 09:00:00', 'created_at' => now(), 'updated_at' => now()],
            ['hotel_id' => $this->alpha->id, 'event_id' => 'e2', 'type' => 'reservation.created', 'version' => 1, 'status' => 'rejected', 'reason' => 'unknown_room', 'payload' => '{}', 'received_at' => '2026-10-22 09:10:00', 'created_at' => now(), 'updated_at' => now()],
          ]);
        });

        Artisan::call('metrics:collect', ['hotel' => 'alpha']);

        $a = $this->metric($this->alpha);
        $this->assertSame([2, 1, 1, 1], [(int) $a->reservations_created, (int) $a->pms_events_accepted, (int) $a->pms_events_rejected, (int) $a->pms_review_open]);
        $this->assertSame(3, (int) $a->stays_active);
    }

    // ---------------------------------------------------------------- the list

    public function test_the_list_has_every_hotel_with_its_numbers_and_what_needs_attention()
    {
        $this->makeRoom($this->alpha, 101);
        Artisan::call('metrics:collect', ['hotel' => 'alpha']);
        // beta was never counted

        $answer = $this->admin('GET', 'hotels')->assertOk();
        $hotels = collect($answer->json('hotels'))->keyBy('slug');

        $this->assertSame(['Alpha Palace', 1, false], [$hotels['alpha']['name'], $hotels['alpha']['today']['rooms_total'], $hotels['alpha']['pms']['linked']]);
        $this->assertContains('tablets_offline', $hotels['alpha']['attention']);
        $this->assertNull($hotels['beta']['today']);
        $this->assertContains('numbers_old', $hotels['beta']['attention']);
        // nothing secret
        $this->assertStringNotContainsString('enrollment', json_encode($answer->json()));
    }

    public function test_a_linked_hotel_with_things_to_review_or_no_comparison_is_flagged()
    {
        Artisan::call('pms:mode', ['hotel' => 'alpha', '--protocol' => 'v1', '--reservations' => 'live']);
        Tenant::runAs($this->alpha, function () {
          DB::table('pms_outbox')->insert(['hotel_id' => $this->alpha->id, 'event_id' => 'o1', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '1', 'version' => 1, 'payload' => '{}', 'status' => 'review', 'created_at' => now(), 'updated_at' => now()]);
        });
        Artisan::call('metrics:collect');

        $row = collect($this->admin('GET', 'hotels')->json('hotels'))->keyBy('slug')['alpha'];
        $this->assertTrue($row['pms']['linked']);
        $this->assertContains('pms_review', $row['attention']);
        $this->assertContains('not_compared', $row['attention']);

        Tenant::runAs($this->alpha, function () { PmsSetting::first()->update(['last_reconciled_on' => '2026-10-22']); });
        $row = collect($this->admin('GET', 'hotels')->json('hotels'))->keyBy('slug')['alpha'];
        $this->assertNotContains('not_compared', $row['attention']);
    }

    public function test_the_summary_adds_the_hotels_up_and_lists_those_that_need_attention()
    {
        $this->makeRoom($this->alpha, 101);
        $this->makeRoom($this->alpha, 102);
        DB::table('rooms')->where('RoomNumber', 102)->update(['roomStatus' => 2]);
        Artisan::call('metrics:collect');

        $summary = $this->admin('GET', 'summary')->assertOk();
        $this->assertSame([Hotel::count(), Hotel::count(), 0, 2, 1], [$summary->json('hotels'), $summary->json('active'), $summary->json('linked_to_pms'), $summary->json('rooms_total'), $summary->json('rooms_occupied')]);
        $this->assertNotEmpty($summary->json('needing_attention'));
    }

    public function test_one_hotel_comes_with_its_history_and_what_is_set_up_but_never_a_secret()
    {
        Artisan::call('metrics:collect', ['hotel' => 'alpha']);
        Artisan::call('metrics:collect', ['hotel' => 'alpha', '--date' => '2026-10-23']);
        (new \App\Models\HotelIntegration())->forceFill(['hotel_id' => $this->alpha->id, 'sms_enabled' => 1, 'otp_enabled' => 1, 'sms_token' => 'SECRET-SMS', 'authentica_key' => 'SECRET-KEY'])->save();

        $this->assertFalse($this->admin('GET', 'hotels/'.$this->alpha->id)->json('hotel.enrolled'));   // no tablet secret yet
        $this->alpha->newEnrollmentSecret();
        $answer = $this->admin('GET', 'hotels/'.$this->alpha->id)->assertOk();
        $this->assertCount(2, $answer->json('hotel.history'));
        $this->assertSame(['sms' => true, 'whatsapp_otp' => true, 'door_locks' => false, 'smart_home_account' => false, 'lock_account' => false], $answer->json('hotel.integrations'));
        $this->assertTrue($answer->json('hotel.enrolled'));
        $this->assertStringNotContainsString('SECRET', json_encode($answer->json()));
        $this->admin('GET', 'hotels/9999')->assertStatus(404);
    }

    // ---------------------------------------------------------------- what an operator changes

    public function test_the_dashboard_adds_a_hotel_and_shows_its_secrets_once_and_it_is_written_in_the_log()
    {
        $answer = $this->admin('POST', 'hotels', ['name' => 'Gamma Tower', 'domain' => 'gamma.example.test'])->assertOk();

        $this->assertSame('gamma-tower', $answer->json('hotel.slug'));
        $this->assertSame(10, strlen($answer->json('project_password')));
        $this->assertSame(20, strlen($answer->json('enrollment_secret')));
        $hotel = Hotel::where('slug', 'gamma-tower')->first();
        $this->assertTrue($hotel->checkEnrollmentSecret($answer->json('enrollment_secret')));
        $this->assertNotNull(HotelMetric::where('hotel_id', $hotel->id)->first());
        $this->assertSame(['hotel.created', $hotel->id], [DB::table('admin_audit')->value('action'), (int) DB::table('admin_audit')->value('hotel_id')]);

        // a name that is used, or nothing: refused with the reasons
        $this->admin('POST', 'hotels', ['name' => 'Gamma Tower'])->assertStatus(422);
        $this->admin('POST', 'hotels', [])->assertStatus(422);
        // the same code as the command
        $this->assertSame(0, Artisan::call('hotel:create', ['name' => 'Delta']));
        $this->assertNotNull(Hotel::where('slug', 'delta')->first());
    }

    public function test_a_hotel_is_stopped_and_started_and_its_apps_feel_it()
    {
        $this->makeStaff($this->alpha, 'STAFF', 1001, 'Reception');
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/active', ['active' => false])->assertOk()->assertJsonPath('active', false);
        $this->getJson('/api/reservations/getUpcomingReservations?my_token=STAFF', ['X-Hotel' => 'alpha'])->assertStatus(403);

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/active', ['active' => true])->assertOk();
        $this->getJson('/api/reservations/getUpcomingReservations?my_token=STAFF', ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertSame(['hotel.stopped', 'hotel.started'], DB::table('admin_audit')->orderBy('id')->pluck('action')->all());
    }

    public function test_the_checkin_runner_of_a_hotel_is_read_and_switched_in_its_database()
    {
        config(['services.firebase.database_url' => 'https://test-database.firebaseio.com', 'services.firebase.credentials_file' => null]);
        $sent = [];
        Http::fake(function ($request) use (&$sent) {
          if ($request->method() === 'PATCH') {
            $sent[] = [$request->url(), $request->data()];
            return Http::response($request->data());
          }
          return Http::response(1);
        });

        $this->admin('GET', 'hotels/'.$this->alpha->id.'/checkin-runner')->assertOk()->assertJsonPath('enabled', true);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/checkin-runner', ['enabled' => false])->assertOk()->assertJsonPath('enabled', false);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/checkin-runner', ['enabled' => true])->assertOk();

        $this->assertCount(2, $sent);
        $this->assertStringContainsString('/'.$this->alpha->firebase_prefix.'/ProjectVariables.json', $sent[0][0]);
        $this->assertSame(['CheckinRunner' => 0], $sent[0][1]);
        $this->assertSame(['CheckinRunner' => 1], $sent[1][1]);
        $this->assertSame(['hotel.checkin_runner_off', 'hotel.checkin_runner_on'], DB::table('admin_audit')->orderBy('id')->pluck('action')->all());
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/checkin-runner', [])->assertStatus(422);
        $this->admin('POST', 'hotels/99999/checkin-runner', ['enabled' => true])->assertStatus(404);
    }

    public function test_the_smart_home_account_of_a_hotel_is_made_at_the_tuya_cloud_and_saved_with_its_password()
    {
        config(['services.tuya.client_id' => 'cid', 'services.tuya.client_secret' => 'csecret', 'services.tuya.base_url' => 'https://tuya.example.test', 'services.tuya.app_schema' => 'ratcoApp']);
        $calls = [];
        Http::fake(function ($request) use (&$calls) {
          $calls[] = [$request->method(), parse_url($request->url(), PHP_URL_PATH), json_decode($request->body(), true)];
          if (strpos($request->url(), '/v1.0/token') !== false) {
            return Http::response(['success' => true, 'result' => ['access_token' => 'ACCESS', 'expire_time' => 7200]]);
          }
          return Http::response(['success' => true, 'result' => ['uid' => 'eu123']]);
        });

        $made = $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'alpha.hotel@example.test'])->assertOk()->assertJsonPath('result', 'success');
        $password = $made->json('password');
        $this->assertMatchesRegularExpression('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,20}$/', $password);

        $this->assertSame(['GET', '/v1.0/token'], [$calls[0][0], $calls[0][1]]);
        $this->assertSame(['POST', '/v1.0/apps/ratcoApp/user'], [$calls[1][0], $calls[1][1]]);
        $this->assertSame(['country_code' => '966', 'username' => 'alpha.hotel@example.test', 'password' => md5($password), 'username_type' => 2], $calls[1][2]);
        // the account is in the hotel (encrypted), and the hotel list says so; the secret is not in the audit
        $integration = HotelIntegration::where('hotel_id', $this->alpha->id)->first();
        $this->assertSame('alpha.hotel@example.test', $integration->smart_user);
        $this->assertSame($password, $integration->smart_password);
        $this->assertSame('hotel.smart_account_made', DB::table('admin_audit')->latest('id')->value('action'));
        $this->assertStringNotContainsString($password, (string) DB::table('admin_audit')->latest('id')->value('detail'));
    }

    public function test_the_smart_home_account_is_refused_when_the_schema_is_missing_or_the_cloud_says_no()
    {
        config(['services.tuya.client_id' => 'cid', 'services.tuya.client_secret' => 'csecret', 'services.tuya.base_url' => 'https://tuya.example.test', 'services.tuya.app_schema' => null]);
        Http::fake();
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'a@example.test'])->assertStatus(502)->assertJsonPath('result', 'failed');

        // no keys of the project on the server: the answer says so
        config(['services.tuya.app_schema' => 'ratcoApp', 'services.tuya.client_secret' => null]);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'a@example.test'])->assertStatus(502)->assertSee('TUYA_CLIENT_SECRET');

        config(['services.tuya.client_secret' => 'csecret']);
        Http::fake(function ($request) {
          return strpos($request->url(), '/v1.0/token') !== false
            ? Http::response(['success' => true, 'result' => ['access_token' => 'ACCESS', 'expire_time' => 7200]])
            : Http::response(['success' => false, 'code' => 2001, 'msg' => 'permission deny']);
        });
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'a@example.test'])->assertStatus(502)->assertJsonPath('result', 'failed');
        $this->assertEmpty(HotelIntegration::where('hotel_id', $this->alpha->id)->first()->smart_user ?? null);

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'not-an-email'])->assertStatus(422);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/smart-account', ['email' => 'a@example.test', 'password' => 'short'])->assertStatus(422);
    }

    public function test_a_new_enrollment_secret_replaces_the_old_one()
    {
        $old = $this->alpha->newEnrollmentSecret();
        $new = $this->admin('POST', 'hotels/'.$this->alpha->id.'/enrollment')->assertOk()->json('enrollment_secret');

        $hotel = Hotel::find($this->alpha->id);
        $this->assertTrue($hotel->checkEnrollmentSecret($new));
        $this->assertFalse($hotel->checkEnrollmentSecret($old));
    }

    public function test_the_link_with_a_pms_is_set_from_the_dashboard_and_the_credentials_are_shown_once()
    {
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms', [
          'protocol' => 'v1', 'pms_hotel_id' => '17', 'base_url' => 'https://pms.example.test/api/grms/v1', 'currency' => 'sar', 'prices_include_tax' => false, 'reservations' => 'shadow', 'stays' => 'shadow',
        ])->assertOk();

        $pms = $this->admin('GET', 'hotels/'.$this->alpha->id.'/pms')->assertOk()->json('pms');
        $this->assertSame(['v1', '17', 'SAR', false, 'shadow', 'off'], [$pms['protocol'], $pms['pms_hotel_id'], $pms['currency'], $pms['prices_include_tax'], $pms['modes']['reservations'], $pms['modes']['housekeeping']]);
        $this->assertFalse($pms['linked']);   // shadow is not live

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms', ['reservations' => 'live'])->assertOk();
        $this->assertTrue($this->admin('GET', 'hotels/'.$this->alpha->id.'/pms')->json('pms.linked'));

        $credentials = $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'rotate', 'confirm_password' => 'a-long-password-1'])->assertOk()->json('credentials');
        $this->assertSame(['in', 'out'], array_keys($credentials));
        $this->assertSame(48, strlen($credentials['in']['secret']));
        $this->assertTrue(PmsCredential::where('key_id', $credentials['out']['key_id'])->where('active', true)->exists());
        // what is shown afterwards has no secret
        $shown = json_encode($this->admin('GET', 'hotels/'.$this->alpha->id.'/pms')->json());
        $this->assertStringNotContainsString($credentials['in']['secret'], $shown);
        $this->assertStringContainsString($credentials['in']['key_id'], $shown);

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'revoke', 'confirm_password' => 'a-long-password-1'])->assertOk();
        $this->assertSame(0, PmsCredential::where('hotel_id', $this->alpha->id)->where('active', true)->count());
        $this->assertSame(['pms.settings', 'pms.settings', 'pms.credentials_rotated', 'pms.credentials_revoked'], DB::table('admin_audit')->orderBy('id')->pluck('action')->all());
    }

    public function test_the_dashboard_shows_what_waits_and_runs_the_two_checks_of_the_link()
    {
        $id = $this->alpha->id;
        $this->admin('POST', 'hotels/'.$id.'/pms', ['protocol' => 'v1', 'pms_hotel_id' => '17', 'base_url' => 'https://pms.example.test/api/grms/v1', 'reservations' => 'live'])->assertOk();
        $this->admin('POST', 'hotels/'.$id.'/pms/credentials', ['action' => 'rotate', 'confirm_password' => 'a-long-password-1'])->assertOk();
        DB::table('pms_outbox')->insert([
          ['hotel_id' => $id, 'event_id' => 'w1', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '1', 'version' => 1, 'payload' => '{}', 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
          ['hotel_id' => $id, 'event_id' => 'w2', 'type' => 'room.housekeeping_status_changed', 'entity_type' => 'room', 'entity_id' => '2', 'version' => 1, 'payload' => '{}', 'status' => 'review', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('pms_differences')->insert(['hotel_id' => $id, 'day' => '2026-10-24', 'kind' => 'dates_differ', 'reference' => '9', 'detail' => 'x', 'resolved' => false, 'created_at' => now(), 'updated_at' => now()]);

        $health = $this->admin('GET', 'hotels/'.$id.'/pms')->assertOk()->json('pms.health');
        $this->assertSame([1, 1, 1], [$health['out_waiting'], $health['out_in_review'], $health['differences_open']]);
        $this->assertSame(['rooms_linked', 'rooms_total', 'suites_linked', 'suites_total', 'last_received_at', 'last_sent_at', 'in_refused', 'charges_in_review'], array_values(array_intersect(['rooms_linked', 'rooms_total', 'suites_linked', 'suites_total', 'last_received_at', 'last_sent_at', 'in_refused', 'charges_in_review'], array_keys($health))));

        // the comparison of today with what the PMS answers
        Http::fake(['pms.example.test/*' => Http::response(['date' => '2026-10-24', 'reservations' => [['id' => '7', 'check_in_date' => '2026-10-24', 'check_out_date' => '2026-10-26', 'rooms' => ['0101']]], 'charges' => []], 200), '*' => Http::response(['ok' => true])]);
        $compare = $this->admin('POST', 'hotels/'.$id.'/pms/check', ['action' => 'compare'])->assertOk();
        $this->assertSame(1, $compare->json('differences'));
        $this->assertNotNull(DB::table('pms_settings')->where('hotel_id', $id)->value('last_reconciled_on'));

        // the report of the synchronisation changes nothing
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['pms.example.test/*' => Http::response(['rooms' => [['code' => '0101', 'number' => 101]], 'suites' => [], 'revenue_codes' => [], 'reservations' => []], 200)]);
        $sync = $this->admin('POST', 'hotels/'.$id.'/pms/check', ['action' => 'sync'])->assertOk();
        $this->assertTrue($sync->json('report.dry'));
        $this->assertSame(0, DB::table('pms_room_map')->count());

        // the PMS does not answer: the operator reads why
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['pms.example.test/*' => Http::response([], 500)]);
        $this->admin('POST', 'hotels/'.$id.'/pms/check', ['action' => 'compare'])->assertStatus(502)->assertJsonPath('result', 'failed');
        $this->admin('POST', 'hotels/'.$id.'/pms/check', ['action' => 'other'])->assertStatus(422);
    }

    public function test_a_bad_setting_of_the_link_is_refused_and_changes_nothing()
    {
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms', ['protocol' => 'v9'])->assertStatus(422);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms', ['reservations' => 'sometimes'])->assertStatus(422);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms', ['base_url' => 'not a url'])->assertStatus(422);
        $this->admin('POST', 'hotels/9999/pms', ['protocol' => 'v1'])->assertStatus(404);
        $this->assertSame(0, DB::table('pms_settings')->count());
    }

    public function test_none_of_this_opens_without_a_session()
    {
        foreach (['GET hotels', 'GET summary', 'POST hotels', 'GET hotels/1', 'POST hotels/1/active', 'POST hotels/1/enrollment', 'GET hotels/1/pms', 'POST hotels/1/pms', 'POST hotels/1/pms/credentials'] as $call) {
          [$method, $path] = explode(' ', $call);
          $this->json($method, '/api/admin/'.$path)->assertStatus(401);
        }
    }
}
