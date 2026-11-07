<?php

namespace Tests\Feature;

use App\Models\PersonalAccessToken;
use App\Models\Serviceemployee;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Login and tokens of the staff (Laravel Sanctum under the old "my_token" field).
 */
class StaffAuthTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
    }

    // a staff member who can log in with $password
    private function staffWithPassword($hotel, int $job, string $department, string $password, string $token = null): Serviceemployee
    {
        $employee = $this->makeStaff($hotel, $token ?: 'unused-'.$job, $job, $department);
        DB::table('serviceemployees')->where('id', $employee->id)->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);
        return $employee;
    }

    private function login($hotel, int $job, string $password, array $extra = [])
    {
        return $this->postJson('/api/users/login', array_merge(['job_number' => $job, 'password' => $password], $extra), ['X-Hotel' => $hotel->slug]);
    }

    // the guard keeps the user it found for the whole test, a real request starts from nothing
    private function whoami(array $headers, string $query = '')
    {
        $this->app['auth']->forgetGuards();
        return $this->getJson('/api/_whoami'.$query, $headers);
    }

    private function newUser(array $extra = []): array
    {
        return array_merge([
          'name' => 'New Staff', 'job_number' => 5001, 'password' => 'secret123',
          'department' => 'Cleanup', 'mobile' => '0500000000',
        ], $extra);
    }

    // ------------------------------------------------------------------ the holes that were closed

    public function test_the_token_of_an_employee_is_not_given_to_whoever_asks_for_the_employee()
    {
        $employee = $this->makeStaff($this->alpha, 'SECRET-TOKEN', 1001);

        // the staff list is not public: a token is needed
        $this->postJson('/api/users/getUserById', ['user_id' => $employee->id], ['X-Hotel' => 'alpha'])->assertStatus(401);

        $response = $this->postJson('/api/users/getUserById', ['user_id' => $employee->id, 'my_token' => 'SECRET-TOKEN'], ['X-Hotel' => 'alpha']);

        $response->assertOk()->assertJsonPath('jobNumber', 1001);
        $this->assertStringNotContainsString('SECRET-TOKEN', $response->getContent());
        $this->assertStringNotContainsString('mytoken', $response->getContent());
    }

    public function test_an_employee_can_only_be_added_by_admin_or_reception_with_a_valid_token()
    {
        $this->makeStaff($this->alpha, 'RECEPTION-TOKEN', 1001, 'Reception');
        $this->makeStaff($this->alpha, 'CLEANER-TOKEN', 1002, 'Cleanup');
        $headers = ['X-Hotel' => 'alpha'];

        $this->postJson('/api/users/addUser', $this->newUser(), $headers)->assertJsonPath('result', 'failed');
        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => 'guess']), $headers)->assertJsonPath('result', 'failed');
        // a cleaner must not be able to make himself an administrator
        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => 'CLEANER-TOKEN', 'department' => 'Admin']), $headers)->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('serviceemployees')->where('jobNumber', 5001)->count());

        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => 'RECEPTION-TOKEN']), $headers)->assertJsonPath('result', 'success');
        $this->assertSame(1, DB::table('serviceemployees')->where('jobNumber', 5001)->count());
    }

    public function test_the_apps_can_not_create_the_first_employee_of_a_hotel()
    {
        $this->postJson('/api/users/addUser', $this->newUser(), ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('serviceemployees')->count());
    }

    public function test_the_first_administrator_is_made_with_the_command()
    {
        $this->artisan('hotel:admin', ['hotel' => 'alpha', '--name' => 'Boss', '--job-number' => '9001', '--mobile' => '0500000000', '--password' => 'longenough1'])
             ->assertExitCode(0);
        $this->assertDatabaseHas('serviceemployees', ['jobNumber' => 9001, 'department' => 'Admin', 'hotel_id' => $this->alpha->id]);

        $this->login($this->alpha, 9001, 'longenough1')->assertJsonPath('result', 'success');

        $this->artisan('hotel:admin', ['hotel' => 'alpha', '--name' => 'Boss', '--job-number' => '9001', '--mobile' => '1', '--password' => 'longenough1'])->assertExitCode(1);
        $this->artisan('hotel:admin', ['hotel' => 'alpha', '--name' => 'X', '--job-number' => '9002', '--mobile' => '1', '--password' => 'short'])->assertExitCode(1);
        $this->artisan('hotel:admin', ['hotel' => 'nobody'])->assertExitCode(1);
    }

    public function test_the_employee_record_in_firebase_holds_no_secret()
    {
        $this->makeStaff($this->alpha, 'RECEPTION-TOKEN', 1001, 'Reception');

        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => 'RECEPTION-TOKEN']), ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');

        $sent = false;
        Http::assertSent(function ($request) use (&$sent) {
          if ($request->method() !== 'PUT' || strpos($request->url(), 'ServiceUsers/5001.json') === false) {
            return false;
          }
          $sent = true;
          $this->assertArrayNotHasKey('password', $request->data());
          $this->assertArrayNotHasKey('mytoken', $request->data());
          $this->assertSame('New Staff', $request['name']);
          return true;
        });
        $this->assertTrue($sent);
    }

    // ------------------------------------------------------------------ login

    public function test_login_gives_a_token_that_is_stored_only_as_a_hash()
    {
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');

        $response = $this->login($this->alpha, 1001, 'secret123');

        $response->assertJsonPath('result', 'success');
        $token = $response->json('my_token');
        $this->assertMatchesRegularExpression('/^\d+\|[A-Za-z0-9]{40}$/', $token);
        $plain = explode('|', $token)[1];
        $row = DB::table('personal_access_tokens')->where('token', hash('sha256', $plain))->first();
        $this->assertNotNull($row);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('token', $plain)->count());
        $this->assertSame($this->alpha->id, (int) $row->hotel_id);
        $this->assertNotNull($row->expires_at);
        $this->assertNull($response->json('user.mytoken'));
        $this->assertNull($response->json('user.password'));
    }

    public function test_a_wrong_password_or_the_wrong_hotel_gives_no_token()
    {
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $before = DB::table('personal_access_tokens')->count();

        $this->login($this->alpha, 1001, 'wrong')->assertJsonPath('result', 'failed');
        $this->login($this->beta, 1001, 'secret123')->assertJsonPath('result', 'failed');
        $this->assertSame($before, DB::table('personal_access_tokens')->count());
    }

    public function test_the_token_works_in_the_old_my_token_field_and_as_a_bearer_token()
    {
        Route::middleware(['api', 'auth:sanctum'])->get('/api/_whoami', fn (Request $request) => ['name' => $request->user()->name, 'job' => $request->user()->jobNumber]);
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $token = $this->login($this->alpha, 1001, 'secret123')->json('my_token');

        $this->whoami(['X-Hotel' => 'alpha', 'Authorization' => 'Bearer '.$token])->assertOk()->assertJsonPath('job', 1001);
        $this->whoami(['X-Hotel' => 'alpha'], '?my_token='.urlencode($token))->assertOk()->assertJsonPath('job', 1001);
        $this->whoami(['X-Hotel' => 'alpha'])->assertStatus(401);
        // the old field of the apps goes through the same check
        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => $token]), ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
    }

    public function test_a_token_is_refused_in_another_hotel()
    {
        Route::middleware(['api', 'auth:sanctum'])->get('/api/_whoami', fn (Request $request) => ['job' => $request->user()->jobNumber]);
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $token = $this->login($this->alpha, 1001, 'secret123')->json('my_token');

        $this->whoami(['X-Hotel' => 'alpha', 'Authorization' => 'Bearer '.$token])->assertOk();
        $this->whoami(['X-Hotel' => 'beta', 'Authorization' => 'Bearer '.$token])->assertStatus(401);
        Tenant::runAs($this->beta, fn () => $this->assertFalse(app(TokenService::class)->staff($token) !== null));
        Tenant::runAs($this->alpha, fn () => $this->assertTrue(app(TokenService::class)->staff($token) !== null));
    }

    public function test_an_employee_can_be_logged_in_on_several_devices_but_only_up_to_a_limit()
    {
        config(['tokens.max_per_user' => 3]);
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');

        $tokens = [];
        for ($i = 0; $i < 4; $i++) {
          $tokens[] = $this->login($this->alpha, 1001, 'secret123', ['device_name' => 'tablet '.$i])->json('my_token');
        }

        Tenant::runAs($this->alpha, function () use ($tokens) {
          $tokens_service = app(TokenService::class);
          $this->assertNull($tokens_service->staff($tokens[0]), 'the oldest device is logged out');
          foreach ([1, 2, 3] as $i) {
            $this->assertNotNull($tokens_service->staff($tokens[$i]));
          }
        });
    }

    // ------------------------------------------------------------------ the life of a token

    public function test_a_token_that_ended_is_refused_and_one_in_use_is_renewed()
    {
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $token = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $id = (int) explode('|', $token)[0];

        Tenant::runAs($this->alpha, function () use ($token, $id) {
          $service = app(TokenService::class);

          // nearly ended: using it renews it
          DB::table('personal_access_tokens')->where('id', $id)->update(['expires_at' => now()->addHour(), 'last_used_at' => null]);
          $this->assertNotNull($service->staff($token));
          $this->assertTrue(PersonalAccessToken::find($id)->expires_at->gt(now()->addHours(11)));
          $this->assertNotNull(PersonalAccessToken::find($id)->last_used_at);

          DB::table('personal_access_tokens')->where('id', $id)->update(['expires_at' => now()->subMinute()]);
          $this->assertNull($service->staff($token));
        });
    }

    public function test_tokens_that_ended_are_pruned()
    {
        $employee = $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123', 'LIVE');
        $employee->tokens()->create(['name' => 'old', 'token' => hash('sha256', 'OLD'), 'abilities' => ['staff'], 'hotel_id' => $this->alpha->id, 'expires_at' => now()->subDay()]);

        $this->artisan('tokens:prune')->assertExitCode(0);

        $this->assertSame(1, DB::table('personal_access_tokens')->count());
        $this->assertSame(1, DB::table('personal_access_tokens')->where('token', hash('sha256', 'LIVE'))->count());
    }

    public function test_logout_ends_one_device_and_logout_all_ends_every_device()
    {
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $first = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $second = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $headers = ['X-Hotel' => 'alpha'];

        $this->postJson('/api/users/logout', ['my_token' => $first], $headers)->assertJsonPath('result', 'success');
        $this->postJson('/api/users/logout', ['my_token' => $first], $headers)->assertJsonPath('result', 'failed');
        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => $second]), $headers)->assertJsonPath('result', 'success');

        $third = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $this->postJson('/api/users/logoutAll', ['my_token' => $third], $headers)->assertJsonPath('result', 'success');
        $this->postJson('/api/users/addUser', $this->newUser(['my_token' => $second, 'job_number' => 5002]), $headers)->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_a_new_password_logs_the_other_devices_out()
    {
        $this->staffWithPassword($this->alpha, 1001, 'Reception', 'secret123');
        $phone = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $tablet = $this->login($this->alpha, 1001, 'secret123')->json('my_token');
        $headers = ['X-Hotel' => 'alpha'];

        $this->postJson('/api/users/updatePassword', [
          'job_number' => 1001, 'old_password' => 'secret123', 'new_password' => 'newsecret1', 'conf_password' => 'newsecret1', 'my_token' => $phone,
        ], $headers)->assertJsonPath('result', 'success');

        Tenant::runAs($this->alpha, function () use ($phone, $tablet) {
          $this->assertNotNull(app(TokenService::class)->staff($phone), 'the device that changed it stays logged in');
          $this->assertNull(app(TokenService::class)->staff($tablet));
        });
        $this->login($this->alpha, 1001, 'secret123')->assertJsonPath('result', 'failed');
        $this->login($this->alpha, 1001, 'newsecret1')->assertJsonPath('result', 'success');
    }

    public function test_a_deleted_employee_is_gone_and_can_not_log_in_or_use_a_token()
    {
        $this->makeStaff($this->alpha, 'BOSS-TOKEN', 1001, 'Admin');
        $this->staffWithPassword($this->alpha, 2002, 'Cleanup', 'secret123');
        $token = $this->login($this->alpha, 2002, 'secret123', ['department' => 'Cleanup'])->json('my_token');

        $this->postJson('/api/users/deleteUser', ['job_number' => 2002, 'my_token' => 'BOSS-TOKEN'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');

        $this->assertSame(0, DB::table('serviceemployees')->where('jobNumber', 2002)->count());
        $this->login($this->alpha, 2002, 'secret123', ['department' => 'Cleanup'])->assertJsonPath('result', 'failed');
        Tenant::runAs($this->alpha, fn () => $this->assertNull(app(TokenService::class)->staff($token)));
        // a cleaner can not delete anybody
        $this->staffWithPassword($this->alpha, 3003, 'Cleanup', 'x', 'CLEANER');
        $this->postJson('/api/users/deleteUser', ['job_number' => 1001, 'my_token' => 'CLEANER'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');
        $this->assertSame(1, DB::table('serviceemployees')->where('jobNumber', 1001)->count());
    }

    public function test_a_facility_user_gets_a_token_that_does_not_open_the_staff_routes()
    {
        DB::table('facilitytypes')->insert(['Name' => 'Spa', 'created_at' => now(), 'updated_at' => now()]);
        $facilityId = Tenant::runAs($this->alpha, function () {
          $facility = new \App\Models\Facility();
          $facility->TypeId = DB::table('facilitytypes')->value('id');
          $facility->TypeName = 'Spa';
          $facility->Name = 'Alpha spa';
          $facility->Control = 0;
          $facility->photo = 'x';
          $facility->save();
          $user = new \App\Models\Facilityuser();
          $user->facility_id = $facility->id;
          $user->UserName = 'alphaspa';
          $user->Password = 'secret1';
          $user->Name = 'Alpha spa';
          $user->Mobile = '0';
          $user->token = '0';
          $user->save();
          return $facility->id;
        });

        $response = $this->postJson('/api/facilitys/loginFacilityUser', ['facility_id' => $facilityId, 'user' => 'alphaspa', 'password' => 'secret1'], ['X-Hotel' => 'alpha']);

        $response->assertJsonPath('result', 'success');
        $token = $response->json('my_token');
        $this->assertNotEmpty($token);
        Tenant::runAs($this->alpha, function () use ($token) {
          $this->assertNotNull(app(TokenService::class)->find($token, ['facility']));
          $this->assertNull(app(TokenService::class)->staff($token));
        });
    }

    // ------------------------------------------------------------------ the installer (the app that programs the smart devices)

    public function test_an_installer_logs_in_with_his_department_and_programs_the_rooms()
    {
        $this->staffWithPassword($this->alpha, 7001, 'Installer', 'install-pass');
        $this->staffWithPassword($this->alpha, 7002, 'Cleanup', 'clean-pass');
        $room = $this->makeRoom($this->alpha, 101);

        // not in the reception login (no department) ...
        $this->login($this->alpha, 7001, 'install-pass')->assertJsonPath('result', 'failed');
        // ... but with his own department
        $answer = $this->login($this->alpha, 7001, 'install-pass', ['department' => 'Installer']);
        $answer->assertJsonPath('result', 'success');
        $token = $answer->json('my_token');

        $this->postJson('/api/roomsManagement/modifyRoomPowerSwitchInstalled', ['room_id' => $room->id, 'room_status' => 1, 'my_token' => $token], ['X-Hotel' => 'alpha'])
            ->assertOk()->assertJsonPath('result', 'success');

        // another department of the service app can not program the rooms
        $cleaner = $this->login($this->alpha, 7002, 'clean-pass', ['department' => 'Cleanup'])->json('my_token');
        $this->postJson('/api/roomsManagement/modifyRoomPowerSwitchInstalled', ['room_id' => $room->id, 'room_status' => 0, 'my_token' => $cleaner], ['X-Hotel' => 'alpha'])->assertStatus(403);
    }
}
