<?php

namespace Tests\Feature;

use App\Models\Hotel;
use App\Models\Operator;
use App\Models\PmsCredential;
use App\Models\PmsRoomMap;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\Concerns\TalksToSimulatedPms;
use Tests\TestCase;

/**
 * What an operator does from the administration dashboard so that nothing has to be run on the server: the keys of the link with a PMS (typed
 * here), the administrators of a hotel, the operators of the dashboard, the rooms linked to the PMS, the guest app of a hotel.
 * Every sensitive action asks for the password of the operator again.
 */
class AdminManagementTest extends TestCase
{
    use RefreshDatabase, MakesHotels, TalksToSimulatedPms;

    private $password = 'a-long-password-1';
    private $token;
    private $alpha;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->alpha = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->alpha->createDefaultSettings();
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'Owner', '--password' => $this->password]);
        $this->token = $this->postJson('/api/admin/login', ['email' => 'owner@example.test', 'password' => $this->password])->json('token');
    }

    private function admin(string $method, string $path, array $data = [], bool $confirm = true)
    {
        if ($confirm) {
          $data += ['confirm_password' => $this->password];
        }
        return $this->json($method, '/api/admin/'.$path, $data, ['Authorization' => 'Bearer '.$this->token]);
    }

    private function fakeFirebase(): void
    {
        config(['services.firebase.database_url' => 'https://test-database.firebaseio.com', 'services.firebase.credentials_file' => null]);
        Http::fake(function ($request) {
          return Http::response($request->data() ?: 1);
        });
    }

    private function actions(): array
    {
        return DB::table('admin_audit')->orderBy('id')->pluck('action')->all();
    }

    // ---------------------------------------------------------------- the password of the operator

    public function test_a_sensitive_action_needs_the_password_of_the_operator()
    {
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'rotate'], false)->assertStatus(422);
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'rotate', 'confirm_password' => 'wrong-password-123'], false)->assertStatus(422);
        $this->assertSame(0, PmsCredential::count());
        $this->assertSame([], $this->actions());

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'rotate'])->assertOk();
        $this->assertSame(2, PmsCredential::count());
    }

    public function test_five_wrong_passwords_stop_the_confirmation_for_a_while()
    {
        for ($i = 0; $i < 5; $i++) {
          $this->admin('POST', 'operators', ['name' => 'X', 'email' => 'x@example.test', 'confirm_password' => 'wrong-password-123'], false)->assertStatus(422);
        }
        // now even the right password is refused for a while
        $this->admin('POST', 'operators', ['name' => 'X', 'email' => 'x@example.test'])->assertStatus(429);
        $this->assertSame(1, Operator::count());
    }

    // ---------------------------------------------------------------- the keys of the link, typed in the dashboard

    public function test_the_keys_made_by_the_pms_are_typed_in_the_dashboard_and_kept_encrypted()
    {
        $keys = ['in' => ['key_id' => 'grms_pms_to_grms_key_001', 'secret' => str_repeat('a', 24)], 'out' => ['key_id' => 'grms_grms_to_pms_key_002', 'secret' => str_repeat('b', 24)]];
        $answer = $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'set'] + $keys)->assertOk();

        // the secret never comes back, the key ids are shown
        $this->assertStringNotContainsString(str_repeat('a', 24), $answer->getContent());
        $this->assertStringContainsString('grms_pms_to_grms_key_001', $answer->getContent());
        $in = PmsCredential::where('key_id', 'grms_pms_to_grms_key_001')->first();
        $this->assertSame('in', $in->direction);
        $this->assertTrue($in->active);
        $this->assertSame(str_repeat('a', 24), $in->secret);   // decrypted by the model
        $this->assertNotSame(str_repeat('a', 24), DB::table('pms_credentials')->where('key_id', 'grms_pms_to_grms_key_001')->value('secret'));   // the column is encrypted
        $this->assertSame('out', PmsCredential::where('key_id', 'grms_grms_to_pms_key_002')->value('direction'));

        // typed again: the old pair is replaced, not added
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/pms/credentials', ['action' => 'set', 'in' => ['key_id' => 'k-in-new-0001', 'secret' => str_repeat('c', 20)], 'out' => ['key_id' => 'k-out-new-0001', 'secret' => str_repeat('d', 20)]])->assertOk();
        $this->assertSame(['k-in-new-0001', 'k-out-new-0001'], PmsCredential::orderBy('direction')->pluck('key_id')->all());
        $this->assertSame(['pms.credentials_entered', 'pms.credentials_entered'], $this->actions());
    }

    public function test_the_typed_keys_are_checked()
    {
        $good = ['key_id' => 'key-id-number-1', 'secret' => str_repeat('s', 20)];
        $path = 'hotels/'.$this->alpha->id.'/pms/credentials';
        $this->admin('POST', $path, ['action' => 'set', 'in' => $good])->assertStatus(422);   // the other direction is missing
        $this->admin('POST', $path, ['action' => 'set', 'in' => $good, 'out' => ['key_id' => 'key-id-number-2', 'secret' => 'short']])->assertStatus(422);
        $this->admin('POST', $path, ['action' => 'set', 'in' => $good, 'out' => ['key_id' => 'key-id-number-1', 'secret' => str_repeat('t', 20)]])->assertStatus(422);   // the same key id twice
        $this->assertSame(0, PmsCredential::count());

        // a key id belongs to one hotel: the hotel of an incoming message is found from it
        $beta = $this->makeHotel('beta');
        $this->admin('POST', 'hotels/'.$beta->id.'/pms/credentials', ['action' => 'set', 'in' => $good, 'out' => ['key_id' => 'key-id-number-2', 'secret' => str_repeat('t', 20)]])->assertOk();
        $this->admin('POST', $path, ['action' => 'set', 'in' => $good, 'out' => ['key_id' => 'key-id-number-3', 'secret' => str_repeat('u', 20)]])->assertStatus(422);
    }

    // ---------------------------------------------------------------- the administrators of a hotel

    public function test_an_administrator_of_a_hotel_is_made_in_the_dashboard_and_logs_in_to_the_reception()
    {
        $this->fakeFirebase();
        $made = $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins', ['name' => 'Hotel Manager', 'job_number' => '1000', 'mobile' => '0500000000'])->assertOk()->json();
        $this->assertSame('1000', $made['job_number']);
        $this->assertSame(12, strlen($made['password']));   // made here and shown once

        $this->postJson('/api/users/login', ['job_number' => '1000', 'password' => $made['password']], ['X-Hotel' => 'alpha'])->assertOk()->assertJsonPath('result', 'success');
        $this->assertSame('Admin', DB::table('serviceemployees')->where('jobNumber', 1000)->value('department'));

        $list = $this->admin('GET', 'hotels/'.$this->alpha->id.'/admins', [], false)->assertOk()->json('admins');
        $this->assertSame(['Hotel Manager'], array_column($list, 'name'));
        $this->assertStringNotContainsString($made['password'], json_encode($list));

        // the same job number twice in a hotel is refused, in another hotel it is allowed
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins', ['name' => 'Other', 'job_number' => '1000', 'mobile' => '0500000001'])->assertStatus(422);
        $beta = $this->makeHotel('beta');
        $beta->createDefaultSettings();
        $this->admin('POST', 'hotels/'.$beta->id.'/admins', ['name' => 'Other', 'job_number' => '1000', 'mobile' => '0500000001', 'password' => 'Typed-pass-77'])->assertOk()->assertJsonPath('password', null);
        $this->assertSame(['hotel.admin_created', 'hotel.admin_created'], $this->actions());
    }

    public function test_the_password_of_an_administrator_is_reset_and_the_administrator_can_be_removed()
    {
        $this->fakeFirebase();
        $made = $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins', ['name' => 'Hotel Manager', 'job_number' => '1000', 'mobile' => '0500000000', 'password' => 'First-pass-12'])->assertOk();
        $id = $this->admin('GET', 'hotels/'.$this->alpha->id.'/admins', [], false)->json('admins.0.id');

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins/'.$id.'/password', [], false)->assertStatus(422);   // no password of the operator
        $new = $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins/'.$id.'/password')->assertOk()->json('password');
        $this->postJson('/api/users/login', ['job_number' => '1000', 'password' => 'First-pass-12'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'failed');
        $this->postJson('/api/users/login', ['job_number' => '1000', 'password' => $new], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');

        $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins/'.$id.'/delete')->assertOk();
        $this->assertSame(0, DB::table('serviceemployees')->count());
        $this->admin('POST', 'hotels/'.$this->alpha->id.'/admins/'.$id.'/delete')->assertStatus(404);
        $this->assertSame(['hotel.admin_created', 'hotel.admin_password', 'hotel.admin_removed'], $this->actions());
    }

    // ---------------------------------------------------------------- the operators of the dashboard

    public function test_an_operator_is_made_in_the_dashboard_and_can_log_in()
    {
        $made = $this->admin('POST', 'operators', ['name' => 'Second', 'email' => 'Second@Example.test'])->assertOk()->json();
        $this->assertSame(20, strlen($made['password']));
        $this->assertSame('second@example.test', $made['operator']['email']);
        $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $made['password']])->assertOk()->assertJsonPath('result', 'success');

        $this->admin('POST', 'operators', ['name' => 'Again', 'email' => 'second@example.test'])->assertStatus(422);   // the same e-mail
        $this->admin('POST', 'operators', ['name' => 'Short', 'email' => 'short@example.test', 'password' => 'too-short'])->assertStatus(422);
        $this->assertCount(2, $this->admin('GET', 'operators', [], false)->assertOk()->json('operators'));
    }

    public function test_the_password_of_an_operator_is_reset_and_an_operator_is_stopped()
    {
        $made = $this->admin('POST', 'operators', ['name' => 'Second', 'email' => 'second@example.test'])->json();
        $second = $made['operator']['id'];
        $session = $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $made['password']])->json('token');

        $new = $this->admin('POST', 'operators/'.$second.'/password')->assertOk()->json('password');
        // the old sessions of that operator ended, the old password does not work
        $this->json('GET', '/api/admin/me', [], ['Authorization' => 'Bearer '.$session])->assertStatus(401);
        $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $made['password']])->assertJsonPath('result', 'failed');
        $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $new])->assertJsonPath('result', 'success');

        $this->admin('POST', 'operators/'.$second.'/active', ['active' => false])->assertOk();
        $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $new])->assertJsonPath('result', 'failed');
        $this->admin('POST', 'operators/'.$second.'/active', ['active' => true])->assertOk();
        $this->postJson('/api/admin/login', ['email' => 'second@example.test', 'password' => $new])->assertJsonPath('result', 'success');

        // nobody stops himself
        $me = Operator::where('email', 'owner@example.test')->value('id');
        $this->admin('POST', 'operators/'.$me.'/active', ['active' => false])->assertStatus(422);
        $this->assertTrue((bool) Operator::find($me)->active);
        $this->assertContains('operator.stopped', $this->actions());
    }

    public function test_the_second_step_of_an_operator_is_reset()
    {
        $second = $this->admin('POST', 'operators', ['name' => 'Second', 'email' => 'second@example.test'])->json('operator.id');
        Operator::find($second)->forceFill(['totp_enabled' => true, 'totp_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $this->admin('POST', 'operators/'.$second.'/2fa/reset')->assertOk();
        $this->assertFalse((bool) Operator::find($second)->totp_enabled);
        $this->assertNull(Operator::find($second)->totp_secret);
    }

    // ---------------------------------------------------------------- the guest app of a hotel

    public function test_a_new_hotel_starts_with_the_guest_app_on_and_it_is_switched_from_the_dashboard()
    {
        config(['services.firebase.database_url' => 'https://test-database.firebaseio.com', 'services.firebase.credentials_file' => null]);
        $sent = [];
        Http::fake(function ($request) use (&$sent) {
          if ($request->method() === 'PATCH') {
            $sent[] = $request->data();
          }
          return Http::response($request->data() ?: 1);
        });

        $id = $this->admin('POST', 'hotels', ['name' => 'Gamma Hotel', 'slug' => 'gamma', 'firebase_prefix' => 'gammafb'], false)->assertOk()->json('hotel.id');
        $this->assertSame(1, (int) DB::table('projectsvariables')->where('hotel', $id)->value('GuestApp'));
        $this->admin('GET', 'hotels/'.$id, [], false)->assertOk()->assertJsonPath('hotel.guest_app', true);

        $this->admin('POST', 'hotels/'.$id.'/guest-app', ['active' => false], false)->assertOk()->assertJsonPath('active', false);
        $this->assertSame(0, (int) DB::table('projectsvariables')->where('hotel', $id)->value('GuestApp'));
        $this->admin('GET', 'hotels/'.$id, [], false)->assertJsonPath('hotel.guest_app', false);
        $this->assertContains(['GuestApp' => 0], $sent);   // the database of the tablets has it too
        $this->assertContains('hotel.guest_app_off', $this->actions());
    }

    // ---------------------------------------------------------------- the rooms of the PMS

    public function test_the_rooms_are_linked_to_the_pms_in_any_mode()
    {
        foreach ([101, 102, 103] as $number) {
          $this->makeRoom($this->alpha, $number);
        }
        $this->linkToSimulatedPms($this->alpha, []);
        $this->pms->rooms = [['code' => '0101', 'number' => 101], ['code' => '0102', 'number' => 102], ['code' => '0999', 'number' => 999]];
        $path = 'hotels/'.$this->alpha->id.'/pms/rooms';

        $before = $this->admin('GET', $path, [], false)->assertOk();
        $before->assertJsonPath('linked', 0)->assertJsonPath('total', 3);

        // the flows are still not live: the link is made all the same, nothing else is brought in
        $report = $this->admin('POST', $path.'/link', [], false)->assertOk()->json('report');
        $this->assertSame(2, $report['linked']);
        $this->assertSame(['0999'], $report['unmapped']);
        $map = DB::table('pms_room_map')->join('rooms', 'rooms.id', '=', 'pms_room_map.room_id')->pluck('rooms.RoomNumber', 'pms_room_map.code')->all();
        $this->assertEquals(['0101' => 101, '0102' => 102], $map);
        $this->assertSame(2, $this->admin('GET', $path, [], false)->json('linked'));
        $this->assertSame(0, DB::table('bookings')->count());

        // a second run changes nothing
        $this->assertSame(0, $this->admin('POST', $path.'/link', [], false)->json('report.linked'));
        $this->assertSame(['pms.rooms_linked', 'pms.rooms_linked'], $this->actions());
    }

    public function test_a_room_is_linked_by_hand_to_a_code_of_the_pms_and_unlinked()
    {
        $room = $this->makeRoom($this->alpha, 101);
        $other = $this->makeRoom($this->alpha, 102);
        $path = 'hotels/'.$this->alpha->id.'/pms/rooms/set';

        $this->admin('POST', $path, ['room_id' => $room->id, 'code' => 'A-101'], false)->assertOk();
        $this->assertSame('A-101', Tenant::runAs($this->alpha, function () use ($room) { return PmsRoomMap::where('room_id', $room->id)->value('code'); }));
        // a code belongs to one room
        $this->admin('POST', $path, ['room_id' => $other->id, 'code' => 'A-101'], false)->assertStatus(422);
        // changed
        $this->admin('POST', $path, ['room_id' => $room->id, 'code' => 'B-101'], false)->assertOk();
        $this->assertSame(1, Tenant::runAs($this->alpha, function () { return PmsRoomMap::count(); }));
        // removed with an empty code
        $this->admin('POST', $path, ['room_id' => $room->id, 'code' => ''], false)->assertOk();
        $this->assertSame(0, Tenant::runAs($this->alpha, function () { return PmsRoomMap::count(); }));
        $this->admin('POST', $path, ['room_id' => 9999, 'code' => 'X'], false)->assertStatus(422);
    }

    // ---------------------------------------------------------------- the installers

    public function test_the_password_of_an_installer_can_be_typed_or_made()
    {
        $made = $this->admin('POST', 'installers', ['name' => 'Made', 'username' => 'made-one'], false)->assertOk()->json();
        $this->assertSame(14, strlen($made['password']));

        $typed = $this->admin('POST', 'installers', ['name' => 'Typed', 'username' => 'typed-one', 'password' => 'A-typed-password-1'], false)->assertOk()->json();
        $this->assertNull($typed['password']);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('A-typed-password-1', \App\Models\Installer::where('username', 'typed-one')->value('password')));

        $this->admin('POST', 'installers', ['name' => 'Short', 'username' => 'short-one', 'password' => 'short'], false)->assertStatus(422);
        $id = \App\Models\Installer::where('username', 'typed-one')->value('id');
        $this->admin('POST', 'installers/'.$id.'/password', ['password' => 'Another-typed-pass-2'], false)->assertOk()->assertJsonPath('password', null);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Another-typed-pass-2', \App\Models\Installer::find($id)->password));
        $this->assertSame(14, strlen($this->admin('POST', 'installers/'.$id.'/password', [], false)->assertOk()->json('password')));
    }

    // ---------------------------------------------------------------- nothing is open

    public function test_none_of_it_is_open_without_a_login()
    {
        foreach ([
          ['GET', 'operators'], ['POST', 'operators'], ['GET', 'hotels/'.$this->alpha->id.'/admins'], ['POST', 'hotels/'.$this->alpha->id.'/admins'],
          ['POST', 'hotels/'.$this->alpha->id.'/guest-app'], ['GET', 'hotels/'.$this->alpha->id.'/pms/rooms'], ['POST', 'hotels/'.$this->alpha->id.'/pms/rooms/link'],
          ['POST', 'hotels/'.$this->alpha->id.'/pms/credentials'],
        ] as [$method, $path]) {
          $this->json($method, '/api/admin/'.$path)->assertStatus(401);
        }
    }
}
