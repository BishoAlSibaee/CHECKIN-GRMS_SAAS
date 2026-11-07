<?php

namespace Tests\Feature;

use App\Models\HotelIntegration;
use App\Models\Serverdevice;
use App\Services\GoogleServiceAccount;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * What the Android apps (the control device, the app that programs the smart devices, the housekeeping app) need from the server: the account of the smart home
 * cloud of the hotel, a door opened by the server, the Firebase token of a control device.
 */
class AndroidAppsBackendTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $roomA;
    private $roomB;
    private $file;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.device' => 'enforce', 'tokens.modes.staff' => 'enforce']);
        $this->alpha = $this->makeHotel('alpha');
        $this->alpha->createDefaultSettings();
        $this->beta = $this->makeHotel('beta');
        $this->makeStaff($this->alpha, 'ADMIN', 1001, 'Admin');
        $this->makeStaff($this->alpha, 'INSTALLER', 1002, 'Installer');
        $this->makeStaff($this->alpha, 'RECEPTION', 1003, 'Reception');
        $this->makeStaff($this->alpha, 'CLEANER', 1004, 'Cleanup');
        $this->roomA = $this->makeRoom($this->alpha, 101);
        $this->roomB = $this->makeRoom($this->alpha, 102);
        DB::table('rooms')->where('id', $this->roomA->id)->update(['LockName' => 'lock-101']);
        DB::table('rooms')->where('id', $this->roomB->id)->update(['LockName' => 'lock-102']);
    }

    protected function tearDown(): void
    {
        if ($this->file) {
          @unlink(storage_path('app/'.$this->file));
        }
        parent::tearDown();
    }

    private function device(string $name, string $rooms): string
    {
        return Tenant::runAs($this->alpha, function () use ($name, $rooms) {
          $device = new Serverdevice();
          $device->name = $name;
          $device->roomsIds = $rooms;
          $device->status = 1;
          $device->token = '';
          $device->save();
          return app(TokenService::class)->issueDeviceToken($device)['token'];
        });
    }

    private function send(string $path, array $data, string $token, string $hotel = 'alpha')
    {
        return $this->postJson('/api/roomsManagement/'.$path, $data + ['my_token' => $token], ['X-Hotel' => $hotel]);
    }

    private function accounts(array $extra = [])
    {
        (new HotelIntegration())->forceFill(['hotel_id' => $this->alpha->id, 'smart_user' => 'smart@hotel.test', 'smart_password' => 'smart-secret', 'lock_user' => 'lock-user', 'lock_password' => 'lock-secret'] + $extra)->save();
    }

    // ---------------------------------------------------------------- the account of the smart home cloud

    public function test_a_control_device_and_the_staff_who_program_the_devices_get_the_account_and_nobody_else()
    {
        $this->accounts();
        $device = $this->device('controller-1', 'all');

        // the housekeeping app logs in to the smart home cloud too (it switches the power of a room)
        foreach ([$device, 'ADMIN', 'INSTALLER', 'CLEANER'] as $token) {
          $this->send('getSmartHomeAccount', [], $token)->assertOk()->assertJsonPath('result', 'success')
            ->assertJsonPath('smart_user', 'smart@hotel.test')->assertJsonPath('smart_password', 'smart-secret')
            ->assertJsonPath('lock_user', 'lock-user')->assertJsonPath('lock_password', 'lock-secret');
        }
        $this->send('getSmartHomeAccount', [], 'RECEPTION')->assertStatus(403);
        $this->postJson('/api/roomsManagement/getSmartHomeAccount', [], ['X-Hotel' => 'alpha'])->assertStatus(401);
        // the token of a device of another hotel is no good here
        $other = Tenant::runAs($this->beta, function () {
          $d = new Serverdevice();
          $d->name = 'b';
          $d->roomsIds = 'all';
          $d->status = 1;
          $d->token = '';
          $d->save();
          return app(TokenService::class)->issueDeviceToken($d)['token'];
        });
        $this->send('getSmartHomeAccount', [], $other)->assertStatus(401);
    }

    public function test_a_hotel_without_the_account_answers_that_it_is_not_set_up_and_the_secrets_are_kept_encrypted()
    {
        $this->send('getSmartHomeAccount', [], 'ADMIN')->assertJsonPath('result', 'failed');

        $this->accounts();
        $row = DB::table('hotel_integrations')->first();
        foreach (['smart_user', 'smart_password', 'lock_user', 'lock_password'] as $column) {
          $this->assertStringNotContainsString('secret', (string) $row->{$column});
          $this->assertStringNotContainsString('hotel.test', (string) $row->{$column});
        }
        // never part of what a model sends
        $this->assertArrayNotHasKey('smart_password', HotelIntegration::first()->toArray());
    }

    // ---------------------------------------------------------------- the dashboard sets the accounts

    public function test_the_operator_sets_the_accounts_and_they_are_never_shown_again()
    {
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'Owner', '--password' => 'a-long-password-1']);
        $session = $this->postJson('/api/admin/login', ['email' => 'owner@example.test', 'password' => 'a-long-password-1'])->json('token');
        $admin = function (string $method, string $path, array $data = []) use ($session) {
          return $this->json($method, '/api/admin/'.$path, $data, ['Authorization' => 'Bearer '.$session]);
        };

        $admin('POST', 'hotels/'.$this->alpha->id.'/integrations', ['smart_user' => 'u@x.test', 'smart_password' => 'p1', 'lock_user' => 'lu', 'lock_password' => 'lp'])->assertOk()->assertJsonPath('changed.0', 'smart_user');
        $this->send('getSmartHomeAccount', [], 'ADMIN')->assertJsonPath('smart_password', 'p1');

        // a field left out stays; an empty one is cleared
        $admin('POST', 'hotels/'.$this->alpha->id.'/integrations', ['smart_password' => 'p2', 'lock_password' => ''])->assertOk();
        $this->send('getSmartHomeAccount', [], 'ADMIN')->assertJsonPath('smart_user', 'u@x.test')->assertJsonPath('smart_password', 'p2')->assertJsonPath('lock_password', null);

        $shown = $admin('GET', 'hotels/'.$this->alpha->id)->json('hotel.integrations');
        $this->assertSame([true, false], [$shown['smart_home_account'], $shown['lock_account']]);
        $this->assertStringNotContainsString('p2', json_encode($admin('GET', 'hotels/'.$this->alpha->id)->json()));
        // the log says what was changed, not the values
        $this->assertStringContainsString('smart_password', (string) DB::table('admin_audit')->where('action', 'hotel.integrations')->orderByDesc('id')->value('detail'));
        $this->assertStringNotContainsString('p2', (string) DB::table('admin_audit')->pluck('detail')->implode(' '));
        $admin('POST', 'hotels/9999/integrations', ['smart_user' => 'x'])->assertStatus(404);
        $this->postJson('/api/admin/hotels/'.$this->alpha->id.'/integrations', ['smart_user' => 'x'])->assertStatus(401);
    }

    // ---------------------------------------------------------------- the door

    private function lockService(bool $works = true, ?array &$calls = null)
    {
        $calls = [];
        Http::swap(new Factory());
        Http::fake(function (Request $request) use ($works, &$calls) {
          $path = parse_url($request->url(), PHP_URL_PATH);
          $calls[] = $request->method().' '.$path;
          if (!$works) {
            return Http::response(['success' => false, 'msg' => 'token invalid'], 200);
          }
          if (strpos($path, '/v1.0/token') !== false) {
            return Http::response(['success' => true, 'result' => ['access_token' => 'tok']]);
          }
          if (strpos($path, 'password-ticket') !== false) {
            return Http::response(['success' => true, 'result' => ['ticket_id' => 'tk']]);
          }
          return Http::response(['success' => true, 'result' => true]);
        });
        config(['services.tuya.client_id' => 'cid', 'services.tuya.client_secret' => 'csecret']);
    }

    public function test_a_control_device_opens_the_door_of_its_room_and_it_is_written_down()
    {
        $this->lockService(true, $calls);
        $device = $this->device('controller-1', 'all');

        $this->send('unlockRoomDoor', ['room_id' => $this->roomA->id], $device)->assertOk()->assertJsonPath('result', 'success');

        $this->assertSame(['GET /v1.0/token', 'POST /v1.0/devices/lock-101/door-lock/password-ticket', 'POST /v1.0/devices/lock-101/door-lock/password-free/open-door'], $calls);
        $row = DB::table('doorsopens')->first();
        $this->assertSame([101, 'device', 'control device'], [(int) $row->Room, $row->Department, $row->Name]);
    }

    public function test_a_device_works_only_on_the_rooms_of_its_list()
    {
        $this->lockService(true, $calls);
        $device = $this->device('controller-2', (string) $this->roomA->id);

        $this->send('unlockRoomDoor', ['room_id' => $this->roomA->id], $device)->assertOk()->assertJsonPath('result', 'success');
        $this->send('unlockRoomDoor', ['room_id' => $this->roomB->id], $device)->assertStatus(403);
        $this->assertCount(3, $calls);   // nothing was asked for the second
    }

    public function test_an_employee_opens_only_the_rooms_he_is_given_and_is_named_in_the_log()
    {
        $this->lockService(true, $calls);
        DB::table('serviceemployees')->where('jobNumber', 1003)->update(['control' => '102']);

        $this->send('unlockRoomDoor', ['room_id' => $this->roomB->id], 'RECEPTION')->assertJsonPath('result', 'success');
        $this->send('unlockRoomDoor', ['room_id' => $this->roomA->id], 'RECEPTION')->assertStatus(403);
        $this->send('unlockRoomDoor', ['room_id' => $this->roomA->id], 'ADMIN')->assertJsonPath('result', 'success');   // control "all"

        $this->assertSame([['Reception', 102], ['Admin', 101]], DB::table('doorsopens')->orderBy('id')->get()->map(function ($r) { return [$r->Department, (int) $r->Room]; })->all());
    }

    public function test_a_room_without_a_lock_a_lock_that_does_not_open_and_a_missing_room_are_answered_clearly()
    {
        $device = $this->device('controller-1', 'all');
        $this->lockService(false);
        $this->send('unlockRoomDoor', ['room_id' => $this->roomA->id], $device)->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('doorsopens')->count());   // nothing opened, nothing written

        DB::table('rooms')->where('id', $this->roomB->id)->update(['LockName' => '']);
        $this->send('unlockRoomDoor', ['room_id' => $this->roomB->id], $device)->assertJsonPath('error', 'the room has no door lock');
        $this->send('unlockRoomDoor', ['room_id' => 99999], $device)->assertJsonPath('error', 'room id is unavailable');
        $this->send('unlockRoomDoor', [], $device)->assertStatus(422);
        $this->postJson('/api/roomsManagement/unlockRoomDoor', ['room_id' => $this->roomA->id], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }

    // ---------------------------------------------------------------- Firebase

    private function useServiceAccount()
    {
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $privateKey, null, $options);
        @unlink($config);
        $this->file = 'json/android-token-test-'.uniqid().'.json';
        File::ensureDirectoryExists(storage_path('app/json'));
        file_put_contents(storage_path('app/'.$this->file), json_encode(['project_id' => 'demo-project', 'client_email' => 'firebase-adminsdk@demo-project.iam.gserviceaccount.com', 'private_key' => $privateKey, 'token_uri' => 'https://oauth2.googleapis.com/token']));
        config(['services.firebase.credentials_file' => $this->file]);
        app()->forgetInstance(GoogleServiceAccount::class);
    }

    public function test_a_control_device_gets_a_firebase_token_that_names_its_hotel_and_its_name_and_stops_in_an_hour()
    {
        $this->useServiceAccount();
        $device = $this->device('controller-1', 'all');

        $jwt = $this->send('deviceFirebaseToken', [], $device)->assertOk()->assertJsonPath('hotel', $this->alpha->firebase_prefix)->json('token');
        $claims = json_decode(base64_decode(strtr(explode('.', $jwt)[1], '-_', '+/')), true)['claims'];

        $this->assertSame(['device', $this->alpha->firebase_prefix, 'controller-1'], [$claims['kind'], $claims['hotel'], $claims['name']]);
        $this->assertGreaterThan(time() * 1000, $claims['until']);
        $this->assertLessThanOrEqual((time() + 3601) * 1000, $claims['until']);
    }

    public function test_only_a_control_device_asks_for_it_and_without_a_service_account_it_is_503()
    {
        $device = $this->device('controller-1', 'all');
        $this->send('deviceFirebaseToken', [], $device)->assertStatus(503);

        $this->useServiceAccount();
        $this->send('deviceFirebaseToken', [], 'ADMIN')->assertStatus(401);
        $this->postJson('/api/roomsManagement/deviceFirebaseToken', [], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }
}
