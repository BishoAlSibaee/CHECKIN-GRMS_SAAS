<?php

namespace Tests\Feature;

use App\Models\Serverdevice;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/** The cloud of the smart home reached by the app of the installer through the server (the secret stays here). */
class TuyaCloudProxyTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $calls;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tokens.modes.staff' => 'enforce', 'tokens.modes.device' => 'enforce', 'services.tuya.client_id' => 'cid', 'services.tuya.client_secret' => 'csecret', 'services.tuya.base_url' => 'https://tuya.example.test']);
        Cache::flush();
        $this->calls = [];
        Http::fake(function (Request $request) {
          $this->calls[] = [$request->method(), parse_url($request->url(), PHP_URL_PATH).(parse_url($request->url(), PHP_URL_QUERY) ? '?'.parse_url($request->url(), PHP_URL_QUERY) : ''), $request->headers()];
          if (strpos($request->url(), '/v1.0/token') !== false) {
            return Http::response(['success' => true, 'result' => ['access_token' => 'ACCESS-1', 'expire_time' => 7200]]);
          }
          return Http::response(['success' => true, 'result' => [['category_id' => 1, 'category_name' => 'AC']]]);
        });
        $this->alpha = $this->makeHotel('alpha');
        $this->makeStaff($this->alpha, 'INSTALLER', 1002, 'Installer');
        $this->makeStaff($this->alpha, 'CLEANER', 1004, 'Cleanup');
    }

    private function proxy(string $token, array $data)
    {
        return $this->postJson('/api/roomsManagement/tuyaProxy', $data + ['my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    public function test_the_installer_reaches_the_infrared_service_and_the_server_signs_the_call()
    {
        $answer = $this->proxy('INSTALLER', ['method' => 'GET', 'path' => '/v2.0/infrareds/dev123/categories']);

        $answer->assertOk()->assertJsonPath('success', true)->assertJsonPath('result.0.category_name', 'AC');
        $this->assertSame(['GET', '/v1.0/token'], [$this->calls[0][0], explode('?', $this->calls[0][1])[0]]);
        [$method, $path, $headers] = $this->calls[1];
        $this->assertSame(['GET', '/v2.0/infrareds/dev123/categories'], [$method, $path]);
        $this->assertSame('cid', $headers['client_id'][0]);
        $this->assertSame('ACCESS-1', $headers['access_token'][0]);
        $this->assertNotEmpty($headers['sign'][0]);
        // the secret is never in what the app gets
        $this->assertStringNotContainsString('csecret', $answer->getContent());
    }

    public function test_the_access_token_is_kept_for_the_next_call_and_a_body_is_sent()
    {
        $this->proxy('INSTALLER', ['method' => 'GET', 'path' => '/v2.0/infrareds/dev123/categories'])->assertOk();
        $this->proxy('INSTALLER', ['method' => 'POST', 'path' => '/v2.0/infrareds/dev123/remotes', 'body' => ['remote_index' => 5]])->assertOk();

        $tokenCalls = array_filter($this->calls, fn ($c) => strpos($c[1], '/v1.0/token') === 0);
        $this->assertCount(1, $tokenCalls);
        $last = end($this->calls);
        $this->assertSame(['POST', '/v2.0/infrareds/dev123/remotes'], [$last[0], $last[1]]);
    }

    public function test_only_the_paths_of_the_infrared_service_and_the_lock_tests_are_allowed()
    {
        foreach (['/v1.0/users/abc', '/v1.0/devices/dev1/commands', '/v2.0/infrareds/../token', '/v1.0/token?grant_type=1', 'https://evil.test/x'] as $path) {
          $this->proxy('INSTALLER', ['method' => 'GET', 'path' => $path])->assertStatus(422);
        }
        $this->proxy('INSTALLER', ['method' => 'POST', 'path' => '/v1.0/devices/lock1/door-lock/password-ticket'])->assertOk();
        $this->assertSame([], array_filter($this->calls, fn ($c) => strpos($c[1], '/users/') !== false));
    }

    public function test_only_the_staff_who_program_the_devices_can_use_it()
    {
        $this->proxy('CLEANER', ['method' => 'GET', 'path' => '/v2.0/infrareds/dev123/categories'])->assertStatus(403);
        $this->postJson('/api/roomsManagement/tuyaProxy', ['method' => 'GET', 'path' => '/v2.0/infrareds/dev123/categories'], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->assertSame([], $this->calls);
    }

    public function test_a_hotel_without_an_account_gets_a_clear_failure()
    {
        config(['services.tuya.client_id' => null, 'services.tuya.client_secret' => null]);

        $this->proxy('INSTALLER', ['method' => 'GET', 'path' => '/v2.0/infrareds/dev123/categories'])->assertStatus(502)->assertJsonPath('result', 'failed');
    }

    public function test_a_control_device_can_send_a_command_to_an_infrared_remote()
    {
        $token = Tenant::runAs($this->alpha, function () {
          $device = new Serverdevice();
          $device->name = 'controller-1';
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return app(TokenService::class)->issueDeviceToken($device)['token'];
        });

        $this->proxy($token, ['method' => 'POST', 'path' => '/v2.0/infrareds/ir1/air-conditioners/ac1/scenes/command', 'body' => ['power' => '1', 'mode' => '0', 'temp' => '24', 'wind' => '1']])->assertOk()->assertJsonPath('success', true);
        $this->proxy($token, ['method' => 'GET', 'path' => '/v1.0/users/abc'])->assertStatus(422);
    }
}
