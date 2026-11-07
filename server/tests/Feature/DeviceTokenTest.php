<?php

namespace Tests\Feature;

use App\Models\Serverdevice;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The control devices of the rooms: each one has a token of its own and only works on its own rooms.
 */
class DeviceTokenTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $roomA;
    private $roomB;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
        $this->makeStaff($this->alpha, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->alpha, 'CLEANER', 1002, 'Cleanup');
        $this->roomA = $this->makeRoom($this->alpha, 101);
        $this->roomB = $this->makeRoom($this->alpha, 102);
    }

    private function device($hotel, string $name, string $rooms = 'all'): Serverdevice
    {
        return Tenant::runAs($hotel, function () use ($name, $rooms) {
          $device = new Serverdevice();
          $device->name = $name;
          $device->roomsIds = $rooms;
          $device->status = 1;
          $device->token = '';
          $device->save();
          return $device;
        });
    }

    private function tokenOf(Serverdevice $device): string
    {
        return Tenant::runAs(\App\Models\Hotel::find($device->hotel_id), fn () => app(TokenService::class)->issueDeviceToken($device)['token']);
    }

    private function mode(string $kind, string $mode)
    {
        config(['tokens.modes.'.$kind => $mode]);
    }

    // an order a control device sends: the answer is a normal failure of the order, the token is what is looked at
    private function order(array $data, string $uri = '/api/reservations/addCleanupOrderControlDevice1')
    {
        return $this->postJson($uri, $data, ['X-Hotel' => 'alpha']);
    }

    // ------------------------------------------------------------------ the token

    public function test_a_device_token_is_stored_hashed_belongs_to_the_hotel_and_ends_after_its_days()
    {
        $device = $this->device($this->alpha, 'First');

        $token = $this->tokenOf($device);

        $plain = explode('|', $token)[1];
        $row = DB::table('personal_access_tokens')->where('token', hash('sha256', $plain))->first();
        $this->assertNotNull($row);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('token', $plain)->count());
        $this->assertSame($this->alpha->id, (int) $row->hotel_id);
        $this->assertSame(['device'], json_decode($row->abilities, true));
        $this->assertEqualsWithDelta(config('tokens.device_access_days'), now()->diffInDays($row->expires_at, false), 1);
    }

    public function test_a_new_token_replaces_the_old_one()
    {
        $device = $this->device($this->alpha, 'First');
        $old = $this->tokenOf($device);
        $new = $this->tokenOf($device);

        $this->assertSame(2, DB::table('personal_access_tokens')->where('tokenable_type', Serverdevice::class)->count());   // the token and its refresh token
        Tenant::runAs($this->alpha, function () use ($old, $new) {
          $this->assertNull(app(TokenService::class)->find($old, ['device']));
          $this->assertNotNull(app(TokenService::class)->find($new, ['device']));
        });
    }

    // ------------------------------------------------------------------ the modes

    public function test_in_monitor_mode_a_call_without_a_token_goes_through_and_is_written_down()
    {
        $this->mode('device', 'monitor');
        Log::shouldReceive('channel')->with('token_audit')->once()->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(fn ($message, $context) => $message === 'token device missing' && $context['room_id'] == $this->roomA->id);

        $response = $this->order(['room_id' => $this->roomA->id]);

        $response->assertOk()->assertJsonPath('result', 'failed');   // the order itself fails: the room is not reserved
        $this->assertStringNotContainsString('token', json_encode($response->json()));
    }

    public function test_in_enforce_mode_a_call_without_a_good_token_is_refused()
    {
        $this->mode('device', 'enforce');
        $device = $this->device($this->alpha, 'First');
        $good = $this->tokenOf($device);
        $data = ['room_id' => $this->roomA->id];

        $this->order($data)->assertStatus(401)->assertJsonPath('result', 'failed');
        $this->order($data + ['my_token' => 'guess'])->assertStatus(401);
        // the token of a staff member is not a device token
        $this->order($data + ['my_token' => 'RECEPTION'])->assertStatus(401);

        $this->order($data + ['my_token' => $good])->assertOk();
        $this->postJson('/api/reservations/addCleanupOrderControlDevice1', $data, ['X-Hotel' => 'alpha', 'Authorization' => 'Bearer '.$good])->assertOk();
    }

    public function test_off_mode_checks_nothing_and_writes_nothing()
    {
        $this->mode('device', 'off');
        Log::shouldReceive('channel')->never();

        $this->order(['room_id' => $this->roomA->id])->assertOk();
    }

    public function test_every_control_device_route_asks_for_the_token()
    {
        $this->mode('device', 'enforce');
        $uris = [];
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
          if (preg_match('#^api/reservations/\w+ControlDevice[1-5]?$#', $route->uri())) {
            $uris[] = $route->uri();
          }
        }
        $this->assertGreaterThanOrEqual(31, count($uris));

        foreach ($uris as $uri) {
          $this->postJson('/'.$uri, ['room_id' => $this->roomA->id], ['X-Hotel' => 'alpha'])->assertStatus(401);
        }
    }

    // ------------------------------------------------------------------ a device only touches what is its own

    public function test_a_device_works_on_its_own_rooms_only()
    {
        $this->mode('device', 'enforce');
        $device = $this->device($this->alpha, 'First', (string) $this->roomA->id);
        $token = $this->tokenOf($device);

        $this->order(['room_id' => $this->roomA->id, 'my_token' => $token])->assertOk();
        $this->order(['room_id' => $this->roomB->id, 'my_token' => $token])->assertStatus(403);
    }

    public function test_a_device_that_has_all_the_rooms_works_on_any_of_them()
    {
        $this->mode('device', 'enforce');
        $token = $this->tokenOf($this->device($this->alpha, 'First', 'all'));

        $this->order(['room_id' => $this->roomA->id, 'my_token' => $token])->assertOk();
        $this->order(['room_id' => $this->roomB->id, 'my_token' => $token])->assertOk();
    }

    public function test_a_device_can_only_change_its_own_record_and_nobody_else_can_take_its_push_token()
    {
        $this->mode('device', 'enforce');
        $first = $this->device($this->alpha, 'First');
        $second = $this->device($this->alpha, 'Second');
        $firstToken = $this->tokenOf($first);

        // no token: the push token of the controller can not be replaced by somebody else's phone
        $this->postJson('/api/roomsManagement/modifyServerDeviceFirebaseToken', ['device_id' => $first->id, 'token' => 'attacker-phone'], ['X-Hotel' => 'alpha'])->assertStatus(401);
        // the token of another device
        $this->postJson('/api/roomsManagement/modifyServerDeviceFirebaseToken', ['device_id' => $second->id, 'token' => 'attacker-phone', 'my_token' => $firstToken], ['X-Hotel' => 'alpha'])->assertStatus(403);
        $this->assertSame('', DB::table('serverdevices')->where('id', $first->id)->value('token'));
        $this->assertSame('', DB::table('serverdevices')->where('id', $second->id)->value('token'));

        $this->postJson('/api/roomsManagement/modifyServerDeviceFirebaseToken', ['device_id' => $first->id, 'token' => 'my-own-fcm-token', 'my_token' => $firstToken], ['X-Hotel' => 'alpha'])
             ->assertJsonPath('result', 'success');
        $this->assertSame('my-own-fcm-token', DB::table('serverdevices')->where('id', $first->id)->value('token'));
    }

    public function test_the_token_of_a_device_of_another_hotel_or_one_that_ended_is_refused()
    {
        $this->mode('device', 'enforce');
        $betaToken = $this->tokenOf($this->device($this->beta, 'First'));
        $alphaToken = $this->tokenOf($this->device($this->alpha, 'First'));

        $this->order(['room_id' => $this->roomA->id, 'my_token' => $betaToken])->assertStatus(401);

        DB::table('personal_access_tokens')->where('hotel_id', $this->alpha->id)->update(['expires_at' => now()->subMinute()]);
        $this->order(['room_id' => $this->roomA->id, 'my_token' => $alphaToken])->assertStatus(401);
    }

    public function test_a_device_that_is_deleted_loses_its_token()
    {
        $this->mode('staff', 'enforce');
        $device = $this->device($this->alpha, 'First');
        $this->tokenOf($device);

        $this->postJson('/api/roomsManagement/deleteControlDevice', ['device_id' => $device->id, 'my_token' => 'RECEPTION'], ['X-Hotel' => 'alpha'])
             ->assertJsonPath('result', 'success');

        $this->assertSame(0, DB::table('serverdevices')->count());
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_type', Serverdevice::class)->count());
    }

    // ------------------------------------------------------------------ reception manages the devices

    public function test_only_reception_can_add_list_or_delete_a_control_device()
    {
        $this->mode('staff', 'enforce');
        $device = $this->device($this->alpha, 'First');

        foreach (['/api/roomsManagement/addControlDevice', '/api/roomsManagement/getServerDevices'] as $uri) {
          $this->getJson($uri, ['X-Hotel' => 'alpha'])->assertStatus(401);
          $this->getJson($uri.'?my_token=CLEANER', ['X-Hotel' => 'alpha'])->assertStatus(403);
        }
        $this->postJson('/api/roomsManagement/deleteControlDevice', ['device_id' => $device->id], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->postJson('/api/roomsManagement/deleteControlDevice', ['device_id' => $device->id, 'my_token' => 'CLEANER'], ['X-Hotel' => 'alpha'])->assertStatus(403);
        $this->assertSame(1, DB::table('serverdevices')->count());

        $added = $this->getJson('/api/roomsManagement/addControlDevice?my_token=RECEPTION', ['X-Hotel' => 'alpha']);
        $added->assertJsonPath('result', 'success');
        $this->assertNotEmpty($added->json('device_token'));
        $this->assertSame(2, DB::table('serverdevices')->count());
    }

    public function test_the_token_given_when_a_device_is_added_works()
    {
        $this->mode('device', 'enforce');
        $added = $this->getJson('/api/roomsManagement/addControlDevice?my_token=RECEPTION', ['X-Hotel' => 'alpha']);

        $this->order(['room_id' => $this->roomA->id, 'my_token' => $added->json('device_token')])->assertOk();
    }

    public function test_reception_can_give_a_device_a_new_token_and_nobody_else()
    {
        $device = $this->device($this->alpha, 'First');
        $old = $this->tokenOf($device);
        $headers = ['X-Hotel' => 'alpha'];

        $this->postJson('/api/roomsManagement/resetControlDeviceToken', ['device_id' => $device->id], $headers)->assertJsonPath('result', 'failed');
        $this->postJson('/api/roomsManagement/resetControlDeviceToken', ['device_id' => $device->id, 'my_token' => 'CLEANER'], $headers)->assertJsonPath('result', 'failed');
        $this->postJson('/api/roomsManagement/resetControlDeviceToken', ['device_id' => $device->id, 'my_token' => $old], $headers)->assertJsonPath('result', 'failed');

        $response = $this->postJson('/api/roomsManagement/resetControlDeviceToken', ['device_id' => $device->id, 'my_token' => 'RECEPTION'], $headers);
        $response->assertJsonPath('result', 'success');
        Tenant::runAs($this->alpha, function () use ($old, $response) {
          $this->assertNull(app(TokenService::class)->find($old, ['device']));
          $this->assertNotNull(app(TokenService::class)->find($response->json('device_token'), ['device']));
        });
    }

    public function test_the_command_gives_a_new_token_to_a_device_of_a_hotel()
    {
        $device = $this->device($this->alpha, 'Second');
        $old = $this->tokenOf($device);

        $this->artisan('device:token', ['hotel' => 'alpha', 'device' => 'Second'])->assertExitCode(0);
        $this->artisan('device:token', ['hotel' => 'alpha', 'device' => (string) $device->id])->assertExitCode(0);

        Tenant::runAs($this->alpha, fn () => $this->assertNull(app(TokenService::class)->find($old, ['device'])));
        $this->assertSame(2, DB::table('personal_access_tokens')->where('tokenable_type', Serverdevice::class)->count());   // the token and its refresh token
        $this->artisan('device:token', ['hotel' => 'alpha', 'device' => 'Nothing'])->assertExitCode(1);
        $this->artisan('device:token', ['hotel' => 'beta', 'device' => 'Second'])->assertExitCode(1);
        $this->artisan('device:token', ['hotel' => 'nobody', 'device' => 'Second'])->assertExitCode(1);
    }
}
