<?php

namespace Tests\Feature;

use App\Models\Installer;
use App\Models\InstallerAudit;
use App\Models\Serviceemployee;
use App\Services\Totp;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/** The installers of the platform: login with a compulsory second step, the hotels each may enter, the shadow employee, and the audit of what they do. */
class InstallerAccessTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $operator;
    private $step = 1000000;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::fake();
        config(['tokens.modes.staff' => 'enforce', 'services.firebase.database_url' => null]);
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->beta = $this->makeHotel('beta', ['name' => 'Beta Inn']);
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'Owner', '--password' => 'a-long-password-1']);
        $this->operator = $this->postJson('/api/admin/login', ['email' => 'owner@example.test', 'password' => 'a-long-password-1'])->json('token');
    }

    private function admin(string $method, string $path, array $data = [])
    {
        return $this->json($method, '/api/admin/'.$path, $data, ['Authorization' => 'Bearer '.$this->operator]);
    }

    // an installer made by the operator, with his hotels; returns [id, password]
    private function makeInstaller(array $hotels = [], string $username = 'sami'): array
    {
        $made = $this->admin('POST', 'installers', ['name' => 'Sami', 'username' => $username])->assertOk();
        $id = $made->json('installer.id');
        if ($hotels) {
          $this->admin('POST', 'installers/'.$id.'/hotels', ['hotel_ids' => array_map(fn ($h) => $h->id, $hotels)])->assertOk();
        }
        return [$id, $made->json('password')];
    }

    // the whole first login: password, then the first code of the app; returns the session token
    private function firstLogin(string $password, string $username = 'sami'): array
    {
        $first = $this->postJson('/api/installer/login', ['username' => $username, 'password' => $password])->assertStatus(401);
        $secret = $first->json('setup.secret');
        $this->assertTrue($first->json('second_step'));
        $second = $this->postJson('/api/installer/login', ['username' => $username, 'password' => $password, 'code' => Totp::code($secret, Totp::currentStep())])->assertOk();
        return [$second->json('token'), $secret, $second->json('recovery_codes')];
    }

    private function installerCall(string $method, string $path, string $token, array $data = [])
    {
        return $this->json($method, '/api/installer/'.$path, $data, ['Authorization' => 'Bearer '.$token]);
    }

    private function nextCode(string $secret): string
    {
        // a code is good once: the next one is of the next step
        return Totp::code($secret, Totp::currentStep() + (++$this->step - 1000000));
    }

    public function test_the_second_step_is_compulsory_and_the_first_login_sets_it_up()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);

        // password only: no session, the secret of the app is given
        $first = $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password]);
        $first->assertStatus(401)->assertJsonPath('second_step', true);
        $this->assertNotEmpty($first->json('setup.secret'));
        $this->assertStringContainsString('otpauth://totp/', $first->json('setup.uri'));
        $this->assertNull($first->json('token'));

        // a wrong first code does not turn it on
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => '000000'])->assertStatus(401);
        $this->assertFalse(Installer::find($id)->totp_enabled);

        [$token, $secret, $recovery] = $this->firstLogin($password);
        $this->assertTrue(Installer::find($id)->totp_enabled);
        $this->assertCount(8, $recovery);
        $this->installerCall('GET', 'me', $token)->assertOk()->assertJsonPath('installer.username', 'sami');

        // from now on the password alone gives nothing, and a wrong code gives nothing
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password])->assertStatus(401)->assertJsonPath('second_step', true)->assertJsonPath('setup', null);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => '123456'])->assertStatus(401);
        // the code that opened the first session can not be used again, the code of the next step can
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => Totp::code($secret, Totp::currentStep())])->assertStatus(401);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => Totp::code($secret, Totp::currentStep() + 1)])->assertOk();
        // a recovery code works once
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => $recovery[0]])->assertOk();
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password, 'code' => $recovery[0]])->assertStatus(401);
    }

    public function test_wrong_tries_lock_the_login()
    {
        [, $password] = $this->makeInstaller([$this->alpha]);
        for ($i = 0; $i < 5; $i++) {
          $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => 'wrong-password'])->assertStatus(401);
        }
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password])->assertStatus(429);
    }

    public function test_the_installer_sees_and_enters_only_the_hotels_he_was_given()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);

        $hotels = $this->installerCall('GET', 'hotels', $token)->assertOk()->json('hotels');
        $this->assertSame(['alpha'], array_column($hotels, 'slug'));
        $this->installerCall('POST', 'enter', $token, ['hotel_id' => $this->beta->id])->assertStatus(403);
        $this->assertSame(0, Tenant::runAs($this->beta, fn () => Serviceemployee::where('installer_id', $id)->count()));

        $entered = $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->assertOk();
        $shadow = Tenant::runAs($this->alpha, fn () => Serviceemployee::where('installer_id', $id)->first());
        $this->assertSame('Sami (GRMS installer)', $shadow->name);
        $this->assertSame('Installer', $shadow->department);
        $this->assertSame('alpha', $entered->json('hotel.slug'));

        // the token of the hotel works on the routes of the hotel, as an Installer
        $my = $entered->json('my_token');
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'target' => 'light 1', 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertOk();
        // ... and only in its own hotel
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => $my], ['X-Hotel' => 'beta'])->assertStatus(401);
        // entering again keeps the one shadow employee
        $this->installerCall('POST', 'enter', $token, ['hotel_id' => $this->alpha->id])->assertOk();
        $this->assertSame(1, Tenant::runAs($this->alpha, fn () => Serviceemployee::where('installer_id', $id)->count()));
    }

    public function test_taking_a_hotel_away_ends_the_access_at_once()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha, $this->beta]);
        [$token] = $this->firstLogin($password);
        $my = $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->json('my_token');
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertOk();

        $this->admin('POST', 'installers/'.$id.'/hotels', ['hotel_ids' => [$this->beta->id]])->assertOk();

        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->assertSame(0, Tenant::runAs($this->alpha, fn () => Serviceemployee::where('installer_id', $id)->count()));
        $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->assertStatus(403);
        $this->installerCall('POST', 'enter', $token, ['slug' => 'beta'])->assertOk();
    }

    public function test_turning_an_installer_off_ends_his_sessions_and_every_hotel()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);
        $my = $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->json('my_token');

        $this->admin('POST', 'installers/'.$id.'/active', ['active' => false])->assertOk();

        $this->installerCall('GET', 'me', $token)->assertStatus(401);
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password])->assertStatus(401);
    }

    public function test_a_lost_phone_is_reset_by_the_operator_and_the_next_login_sets_up_again()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);

        $this->admin('POST', 'installers/'.$id.'/2fa/reset')->assertOk();

        $this->installerCall('GET', 'me', $token)->assertStatus(401);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $password])->assertStatus(401)->assertJsonPath('second_step', true)->assertJsonStructure(['setup' => ['secret']]);
    }

    public function test_a_password_reset_and_a_change_of_password()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);

        $this->installerCall('POST', 'password', $token, ['current' => 'wrong', 'password' => 'a-brand-new-password'])->assertStatus(422);
        $this->installerCall('POST', 'password', $token, ['current' => $password, 'password' => 'short'])->assertStatus(422);
        $this->installerCall('POST', 'password', $token, ['current' => $password, 'password' => 'a-brand-new-password'])->assertOk();
        $this->installerCall('GET', 'me', $token)->assertOk();

        $new = $this->admin('POST', 'installers/'.$id.'/password')->assertOk()->json('password');
        $this->installerCall('GET', 'me', $token)->assertStatus(401);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => 'a-brand-new-password'])->assertStatus(401)->assertJsonPath('setup', null);
        $this->postJson('/api/installer/login', ['username' => 'sami', 'password' => $new])->assertStatus(401);
    }

    public function test_what_an_installer_changes_through_the_server_is_written_down_and_what_he_only_reads_is_not()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);
        $my = $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->json('my_token');
        $this->makeBuilding($this->alpha);

        $this->postJson('/api/roomsManagement/getBuildings', ['my_token' => $my], ['X-Hotel' => 'alpha']);
        $this->assertSame(0, InstallerAudit::where('action', 'like', 'api.%')->count());

        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'ir.remote_add', 'target' => 'AC 101', 'detail' => ['room' => '101', 'password' => 'secret'], 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertOk();
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'Bad Action', 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertStatus(422);

        $row = InstallerAudit::where('action', 'ir.remote_add')->first();
        $this->assertSame('installer', $row->actor_type);
        $this->assertSame($id, (int) $row->installer_id);
        $this->assertSame('Sami', $row->actor_name);
        $this->assertSame($this->alpha->id, (int) $row->hotel_id);
        $this->assertSame('app', $row->source);
        $this->assertSame(['room' => '101'], $row->detail);
        $this->assertNotNull(InstallerAudit::where('action', 'hotel.enter')->first());
    }

    public function test_a_change_made_through_a_route_of_the_server_is_written_down_by_the_server_without_secrets()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha]);
        [$token] = $this->firstLogin($password);
        $my = $this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->json('my_token');
        $room = $this->makeRoom($this->alpha, 101);

        $this->postJson('/api/roomsManagement/modifyRoomPowerSwitchInstalled', ['room_id' => $room->id, 'room_status' => 1, 'my_token' => $my, 'password' => 'x'], ['X-Hotel' => 'alpha'])->assertOk();
        // a refused or failed call is not a change
        $this->postJson('/api/roomsManagement/modifyRoomPowerSwitchInstalled', ['room_id' => 999999, 'room_status' => 1, 'my_token' => $my], ['X-Hotel' => 'alpha'])->assertOk();

        $rows = InstallerAudit::where('source', 'server')->where('action', 'like', 'api.%')->get();
        $this->assertCount(1, $rows);
        $this->assertSame('api.roomsManagement/modifyRoomPowerSwitchInstalled', $rows[0]->action);
        $this->assertSame($id, (int) $rows[0]->installer_id);
        $this->assertSame((string) $room->id, (string) $rows[0]->detail['room_id']);
        $this->assertArrayNotHasKey('password', $rows[0]->detail);
        $this->assertArrayNotHasKey('my_token', $rows[0]->detail);
    }

    public function test_a_hotel_employee_of_the_department_installer_is_audited_as_a_hotel_user()
    {
        $employee = $this->makeStaff($this->alpha, 'HOTELINST', 7001, 'Installer');

        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.remove', 'target' => 'plug 3', 'my_token' => 'HOTELINST'], ['X-Hotel' => 'alpha'])->assertOk();

        $row = InstallerAudit::first();
        $this->assertSame('hotel_user', $row->actor_type);
        $this->assertNull($row->installer_id);
        $this->assertSame($employee->id, (int) $row->employee_id);
        $this->assertSame($this->alpha->id, (int) $row->hotel_id);
    }

    public function test_other_departments_can_not_write_to_the_audit()
    {
        $this->makeStaff($this->alpha, 'MAID', 7002, 'Cleanup');
        $this->makeStaff($this->alpha, 'BOSS', 7003, 'Admin');
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => 'MAID'], ['X-Hotel' => 'alpha'])->assertStatus(403);
        // an Admin is let in (to test the app) but is not written down as an installer
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => 'BOSS'], ['X-Hotel' => 'alpha'])->assertOk()->assertJsonPath('recorded', false);
        $this->assertSame(0, InstallerAudit::count());
    }

    public function test_the_operator_reads_the_audit_with_filters_and_the_installer_can_not()
    {
        [$id, $password] = $this->makeInstaller([$this->alpha, $this->beta]);
        [$token] = $this->firstLogin($password);
        foreach (['alpha', 'beta'] as $slug) {
          $my = $this->installerCall('POST', 'enter', $token, ['slug' => $slug])->json('my_token');
          $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'scenario.add', 'target' => 'Welcome', 'my_token' => $my], ['X-Hotel' => $slug])->assertOk();
        }

        $all = $this->admin('GET', 'installer-audit')->assertOk();
        $this->assertSame(4, $all->json('total'));
        $this->assertSame(1, $this->admin('GET', 'installer-audit?hotel_id='.$this->beta->id.'&action=scenario')->json('total'));
        $this->assertSame(4, $this->admin('GET', 'installer-audit?installer_id='.$id)->json('total'));
        $this->assertSame(0, $this->admin('GET', 'installer-audit?installer_id=999')->json('total'));
        $this->assertSame(2, $this->admin('GET', 'installer-audit?action=hotel.enter')->json('total'));

        // the installer has no way to it, and the token of a hotel is not a session of the dashboard
        $this->json('GET', '/api/admin/installer-audit', [], ['Authorization' => 'Bearer '.$token])->assertStatus(401);
        $this->json('GET', '/api/admin/installers', [], ['Authorization' => 'Bearer '.$this->installerCall('POST', 'enter', $token, ['slug' => 'alpha'])->json('my_token')])->assertStatus(401);
        // and the session of an installer does not open the routes of a hotel
        $this->postJson('/api/roomsManagement/installerAudit', ['action' => 'device.add', 'my_token' => $token], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }

    public function test_the_dashboard_lists_installers_with_their_hotels_and_a_user_name_is_unique()
    {
        $this->makeInstaller([$this->alpha, $this->beta]);
        $list = $this->admin('GET', 'installers')->assertOk()->json('installers');
        $this->assertCount(1, $list);
        $this->assertEqualsCanonicalizing(['Alpha Palace', 'Beta Inn'], $list[0]['hotels']);
        $this->assertFalse($list[0]['second_step']);
        $this->assertArrayNotHasKey('password', $list[0]);

        $this->admin('POST', 'installers', ['name' => 'Other', 'username' => 'sami'])->assertStatus(422);
        $this->postJson('/api/admin/installers', ['name' => 'X', 'username' => 'x'])->assertStatus(401);
    }
}
