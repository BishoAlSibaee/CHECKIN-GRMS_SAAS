<?php

namespace Tests\Feature;

use App\Models\HotelIntegration;
use App\Services\AuthenticaService;
use App\Services\SmsService;
use App\Services\TuyaService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

class HotelIntegrationTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        config([
          'services.sms.token' => 'GLOBAL-SMS-TOKEN',
          'services.sms.sender' => 'GLOBAL',
          'services.sms.url' => 'https://sms.example.test/messages',
          'services.sms.template' => 'Welcome to {hotel} your password is {password}',
          'services.tuya.client_id' => 'GLOBALID',
          'services.tuya.client_secret' => 'GLOBALSECRET',
          'services.tuya.base_url' => 'https://tuya.example.test',
          'services.authentica.key' => 'GLOBAL-AUTH-KEY',
          'services.authentica.url' => 'https://otp.example.test/send',
          'services.authentica.fallback_email' => 'ops@example.test',
        ]);
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->beta = $this->makeHotel('beta', ['name' => 'Beta Inn']);
        $this->makeStaff($this->alpha, 'T-alpha', 1001, 'Reception');
        $this->makeStaff($this->beta, 'T-beta', 1001, 'Reception');
    }

    private function integration($hotel, array $values): HotelIntegration
    {
        $integration = new HotelIntegration($values);
        $integration->hotel_id = $hotel->id;
        $integration->save();
        return $integration;
    }

    // ------------------------------------------------------------------ SMS

    public function test_a_hotel_with_its_own_sms_account_uses_it()
    {
        Http::fake(['*' => Http::response(['messageId' => 1], 200)]);
        $this->integration($this->alpha, [
          'sms_token' => 'ALPHA-TOKEN', 'sms_sender' => 'ALPHA', 'sms_url' => 'https://alpha-sms.example.test/send',
        ]);

        $answer = Tenant::runAs($this->alpha, function () {
          return app(SmsService::class)->sendPassword('0500000001', '123456');
        });

        $this->assertSame(['messageId' => 1], $answer);
        Http::assertSent(function (Request $request) {
          return $request->url() === 'https://alpha-sms.example.test/send'
              && $request->hasHeader('Authorization', 'Bearer ALPHA-TOKEN')
              && $request['sender'] === 'ALPHA'
              && $request['recipients'] === ['966500000001']
              && $request['body'] === 'Welcome to Alpha Palace your password is 123456';
        });
    }

    public function test_a_hotel_without_an_sms_account_uses_the_one_of_the_installation()
    {
        Http::fake(['*' => Http::response([], 200)]);

        Tenant::runAs($this->beta, function () {
          app(SmsService::class)->sendPassword('0500000002', '654321');
        });

        Http::assertSent(function (Request $request) {
          return $request->url() === 'https://sms.example.test/messages'
              && $request->hasHeader('Authorization', 'Bearer GLOBAL-SMS-TOKEN')
              && $request['sender'] === 'GLOBAL'
              && $request['body'] === 'Welcome to Beta Inn your password is 654321';
        });
    }

    public function test_two_hotels_never_share_an_sms_account()
    {
        Http::fake(['*' => Http::response([], 200)]);
        $this->integration($this->alpha, ['sms_token' => 'ALPHA-TOKEN']);
        $this->integration($this->beta, ['sms_token' => 'BETA-TOKEN']);

        Tenant::runAs($this->alpha, function () { app(SmsService::class)->send('0500000001', 'a'); });
        Tenant::runAs($this->beta, function () { app(SmsService::class)->send('0500000002', 'b'); });

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer ALPHA-TOKEN') && $r['body'] === 'a');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer BETA-TOKEN') && $r['body'] === 'b');
    }

    public function test_a_hotel_can_have_its_own_message_text()
    {
        Http::fake(['*' => Http::response([], 200)]);
        $this->integration($this->alpha, ['sms_template' => 'مرحبا بك في {hotel}، كلمة المرور {password}']);

        Tenant::runAs($this->alpha, function () { app(SmsService::class)->sendPassword('0500000001', '111222'); });

        Http::assertSent(fn (Request $r) => $r['body'] === 'مرحبا بك في Alpha Palace، كلمة المرور 111222');
    }

    public function test_nothing_is_sent_when_no_account_exists_or_the_provider_is_down()
    {
        config(['services.sms.token' => null]);
        Http::fake();
        $this->assertNull(Tenant::runAs($this->beta, fn () => app(SmsService::class)->send('0500000002', 'x')));
        Http::assertNothingSent();

        config(['services.sms.token' => 'T']);
        Http::fake(function () { throw new ConnectionException('provider down'); });
        $this->assertNull(Tenant::runAs($this->beta, fn () => app(SmsService::class)->send('0500000002', 'x')));
    }

    public function test_secrets_are_stored_encrypted_and_never_in_a_response()
    {
        $integration = $this->integration($this->alpha, ['sms_token' => 'ALPHA-TOKEN', 'tuya_client_secret' => 'ALPHA-SECRET', 'authentica_key' => 'ALPHA-KEY']);

        $raw = DB::table('hotel_integrations')->where('id', $integration->id)->first();
        foreach (['sms_token' => 'ALPHA-TOKEN', 'tuya_client_secret' => 'ALPHA-SECRET', 'authentica_key' => 'ALPHA-KEY'] as $column => $plain) {
          $this->assertNotSame($plain, $raw->{$column});
          $this->assertStringNotContainsString($plain, $raw->{$column});
        }
        $this->assertSame('ALPHA-TOKEN', HotelIntegration::find($integration->id)->sms_token);
        $json = $integration->fresh()->toJson();
        foreach (['ALPHA-TOKEN', 'ALPHA-SECRET', 'ALPHA-KEY'] as $plain) {
          $this->assertStringNotContainsString($plain, $json);
        }
    }

    // ------------------------------------------------------------------ WhatsApp code

    public function test_the_whatsapp_code_uses_the_key_of_the_hotel_and_the_right_country_code()
    {
        Http::fake(['*' => Http::response(['success' => true], 200)]);
        $this->integration($this->alpha, ['authentica_key' => 'ALPHA-KEY']);

        Tenant::runAs($this->alpha, fn () => app(AuthenticaService::class)->sendOtp('4455', '0912345678'));
        Tenant::runAs($this->beta, fn () => app(AuthenticaService::class)->sendOtp('6677', '0512345678'));

        Http::assertSent(fn (Request $r) => $r->hasHeader('X-Authorization', 'ALPHA-KEY') && $r['phone'] === '+963912345678' && $r['otp'] === '4455' && $r['fallback_email'] === 'ops@example.test');
        Http::assertSent(fn (Request $r) => $r->hasHeader('X-Authorization', 'GLOBAL-AUTH-KEY') && $r['phone'] === '+966512345678');
    }

    // ------------------------------------------------------------------ Tuya

    public function test_the_tuya_signature_is_the_one_tuya_documents()
    {
        // token request: sign = HMAC-SHA256(client_id + t + "GET\n" + sha256("") + "\n\n" + path, secret)
        $headers = Tenant::runAs($this->beta, fn () => app(TuyaService::class)->signedHeaders('GET', '/v1.0/token?grant_type=1', '', null, 1700000000000));

        $expected = strtoupper(hash_hmac('sha256',
          'GLOBALID'.'1700000000000'."GET\n".'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855'."\n\n".'/v1.0/token?grant_type=1',
          'GLOBALSECRET'));
        $this->assertSame($expected, $headers['sign']);
        $this->assertSame('GLOBALID', $headers['client_id']);
        $this->assertSame('1700000000000', $headers['t']);
        $this->assertArrayNotHasKey('access_token', $headers);

        $withToken = Tenant::runAs($this->beta, fn () => app(TuyaService::class)->signedHeaders('POST', '/v1.0/x', '{"a":1}', 'ACCESS', 1700000000000));
        $expected = strtoupper(hash_hmac('sha256',
          'GLOBALID'.'ACCESS'.'1700000000000'."POST\n".hash('sha256', '{"a":1}')."\n\n".'/v1.0/x',
          'GLOBALSECRET'));
        $this->assertSame($expected, $withToken['sign']);
        $this->assertSame('ACCESS', $withToken['access_token']);
    }

    public function test_the_server_signs_the_door_lock_calls_with_the_account_of_the_hotel()
    {
        Http::fake(['*' => Http::response('{"success":true,"result":{"access_token":"T1"}}', 200)]);
        $this->integration($this->alpha, ['tuya_client_id' => 'ALPHAID', 'tuya_client_secret' => 'ALPHASECRET']);

        // no signature in the request: the app does not know any secret
        $this->postJson('/api/roomsManagement/getTuyaToken', ['my_token' => 'T-alpha'], ['X-Hotel' => 'alpha'])->assertOk();
        $this->postJson('/api/roomsManagement/getTuyaToken', ['my_token' => 'T-beta'], ['X-Hotel' => 'beta'])->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://tuya.example.test/v1.0/token?grant_type=1'
            && $r->hasHeader('client_id', 'ALPHAID') && $r->method() === 'GET');
        Http::assertSent(fn (Request $r) => $r->hasHeader('client_id', 'GLOBALID'));
    }

    public function test_the_ticket_and_unlock_calls_are_signed_by_the_server_too()
    {
        Http::fake(['*' => Http::response('{"success":true}', 200)]);

        $this->postJson('/api/roomsManagement/getTuyaTicket', ['token' => 'ACCESS', 'device_id' => 'dev123', 'my_token' => 'T-beta'], ['X-Hotel' => 'beta'])->assertOk();
        $this->postJson('/api/roomsManagement/unlockWithoutPassword', ['token' => 'ACCESS', 'device_id' => 'dev123', 'ticket_id' => 'tk9', 'my_token' => 'T-beta'], ['X-Hotel' => 'beta'])->assertOk();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://tuya.example.test/v1.0/devices/dev123/door-lock/password-ticket'
            && $r->hasHeader('access_token', 'ACCESS') && $r->hasHeader('sign') && $r->method() === 'POST');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://tuya.example.test/v1.0/devices/dev123/door-lock/password-free/open-door'
            && $r->body() === '{"ticket_id":"tk9"}');
    }

    public function test_an_app_that_signs_itself_still_works()
    {
        Http::fake(['*' => Http::response('{"success":true}', 200)]);

        $this->postJson('/api/roomsManagement/getTuyaToken', ['signed' => 'APPSIGN', 'time' => '1700000000000', 'my_token' => 'T-beta'], ['X-Hotel' => 'beta'])->assertOk();

        Http::assertSent(fn (Request $r) => $r->hasHeader('sign', 'APPSIGN') && $r->hasHeader('t', '1700000000000') && $r->hasHeader('client_id', 'GLOBALID'));
    }

    public function test_a_device_id_can_not_change_the_address_called()
    {
        Http::fake(['*' => Http::response('{}', 200)]);

        $this->postJson('/api/roomsManagement/getTuyaTicket', ['token' => 'ACCESS', 'device_id' => '../../v1.0/users', 'my_token' => 'T-beta'], ['X-Hotel' => 'beta'])->assertOk();

        Http::assertSent(fn (Request $r) => strpos($r->url(), '/../') === false && strpos($r->url(), '%2F..%2F') !== false);
    }

    public function test_the_tuya_secret_is_not_part_of_the_project_variables()
    {
        $gamma = $this->makeHotel('gamma');
        $gamma->createDefaultSettings();
        $this->makeStaff($gamma, 'T-gamma');
        DB::table('projectsvariables')->update(['TuyaClientSecret' => 'LEAK-ME', 'TuyaClientId' => 'someid']);

        $response = $this->getJson('/api/roomsManagement/getProjectVariables?my_token=T-gamma', ['X-Hotel' => 'gamma']);

        $response->assertOk()->assertJsonPath('TuyaClientId', 'someid');
        $this->assertStringNotContainsString('LEAK-ME', $response->getContent());
    }

    public function test_no_tuya_call_is_made_without_an_account()
    {
        config(['services.tuya.client_secret' => null]);
        Http::fake();

        $this->postJson('/api/roomsManagement/getTuyaToken', ['my_token' => 'T-beta'], ['X-Hotel' => 'beta'])
             ->assertOk()
             ->assertJsonPath('result', 'failed');
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------------ the command

    public function test_the_integration_command_saves_and_clears_the_accounts()
    {
        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--sms-sender' => 'ALPHA', '--sms-token' => 'tok-1', '--tuya-client-id' => 'tid'])
             ->assertExitCode(0);

        $row = HotelIntegration::where('hotel_id', $this->alpha->id)->first();
        $this->assertSame('ALPHA', $row->sms_sender);
        $this->assertSame('tok-1', $row->sms_token);
        $this->assertSame('tid', $row->tuya_client_id);

        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--clear' => ['sms']])->assertExitCode(0);
        $row = $row->fresh();
        $this->assertNull($row->sms_token);
        $this->assertNull($row->sms_sender);
        $this->assertSame('tid', $row->tuya_client_id);

        $this->artisan('hotel:integration', ['hotel' => 'nobody'])->assertExitCode(1);
        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--clear' => ['fax']])->assertExitCode(1);
    }

    // ------------------------------------------------------------------ channels

    public function test_a_hotel_can_use_only_the_whatsapp_code()
    {
        // for example a hotel in Syria, where no SMS provider is used yet
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $this->integration($this->alpha, ['sms_enabled' => false]);

        $sms = Tenant::runAs($this->alpha, fn () => app(SmsService::class)->sendPassword('0912345678', '123456'));
        $code = Tenant::runAs($this->alpha, fn () => app(AuthenticaService::class)->sendOtp('123456', '0912345678'));

        $this->assertNull($sms);
        $this->assertNotNull($code);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://otp.example.test/send' && $r['phone'] === '+963912345678');
    }

    public function test_a_hotel_can_turn_the_whatsapp_code_off()
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        $this->integration($this->alpha, ['otp_enabled' => false]);

        $this->assertNull(Tenant::runAs($this->alpha, fn () => app(AuthenticaService::class)->sendOtp('1', '0512345678')));
        $this->assertNotNull(Tenant::runAs($this->alpha, fn () => app(SmsService::class)->send('0512345678', 'x')));
        Http::assertSentCount(1);
    }

    public function test_the_channel_switches_are_set_by_the_command()
    {
        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--sms' => 'off'])->assertExitCode(0);
        $row = HotelIntegration::where('hotel_id', $this->alpha->id)->first();
        $this->assertFalse($row->sms_enabled);
        $this->assertTrue($row->otp_enabled);

        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--sms' => 'on'])->assertExitCode(0);
        $this->assertTrue($row->fresh()->sms_enabled);

        $this->artisan('hotel:integration', ['hotel' => 'alpha', '--otp' => 'maybe'])->assertExitCode(1);
    }

    public function test_the_unused_device_tables_are_gone_and_the_elevator_floor_names_stay()
    {
        foreach (['devices', 'devicedps', 'dpenumes', 'dpvalues'] as $table) {
          $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertTrue(Schema::hasTable('elevator_floors'));
    }

    public function test_the_door_lock_routes_refuse_a_caller_without_a_token_and_never_reach_tuya()
    {
        Http::fake(['*' => Http::response('{"success":true}', 200)]);

        foreach (['getTuyaToken' => [], 'getTuyaTicket' => ['token' => 'ACCESS', 'device_id' => 'dev123'],
                  'unlockWithoutPassword' => ['token' => 'ACCESS', 'device_id' => 'dev123', 'ticket_id' => 'tk9']] as $route => $data) {
          $this->postJson('/api/roomsManagement/'.$route, $data, ['X-Hotel' => 'beta'])->assertStatus(401);
          $this->postJson('/api/roomsManagement/'.$route, $data + ['my_token' => 'guess'], ['X-Hotel' => 'beta'])->assertStatus(401);
          // the token of another hotel is no good either
          $this->postJson('/api/roomsManagement/'.$route, $data + ['my_token' => 'T-alpha'], ['X-Hotel' => 'beta'])->assertStatus(401);
        }

        Http::assertNothingSent();
    }
}
