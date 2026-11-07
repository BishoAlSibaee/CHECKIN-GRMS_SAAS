<?php

namespace Tests\Feature;

use App\Models\Operator;
use App\Models\OperatorSession;
use App\Services\OperatorAuth;
use App\Services\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The login of an operator of the administration dashboard, and its second step (optional).
 */
class AdminAuthTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $password = 'a-long-password-1';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Artisan::call('admin:create', ['email' => 'Owner@Example.test', 'name' => 'The Owner', '--password' => $this->password]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function login(array $data = [], string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/admin/login', $data + ['email' => 'owner@example.test', 'password' => $this->password]);
    }

    private function authed(string $token, string $method, string $path, array $data = [])
    {
        return $this->json($method, '/api/admin/'.$path, $data, ['Authorization' => 'Bearer '.$token]);
    }

    private function token(): string
    {
        return $this->login()->json('token');
    }

    // ---------------------------------------------------------------- email and password

    public function test_an_operator_logs_in_with_email_and_password_and_the_session_is_kept_hashed()
    {
        $answer = $this->login()->assertOk()->assertJsonPath('result', 'success')->assertJsonPath('operator.email', 'owner@example.test')->assertJsonPath('operator.two_factor', false);
        $token = $answer->json('token');

        $this->assertSame(64, strlen($token));
        $this->assertSame(hash('sha256', $token), OperatorSession::first()->token_hash);
        $this->assertNotSame($this->password, Operator::first()->password);
        $this->assertArrayNotHasKey('password', $answer->json('operator'));
        $this->authed($token, 'GET', 'me')->assertOk()->assertJsonPath('operator.name', 'The Owner');
    }

    public function test_a_wrong_password_an_unknown_email_and_a_stopped_operator_get_the_same_answer()
    {
        $wrong = $this->login(['password' => 'nope'])->assertStatus(401)->json();
        $unknown = $this->login(['email' => 'nobody@example.test'])->assertStatus(401)->json();
        DB::table('operators')->update(['active' => false]);
        $stopped = $this->login()->assertStatus(401)->json();

        $this->assertSame($wrong, $unknown);
        $this->assertSame($wrong, $stopped);
    }

    public function test_after_a_few_wrong_passwords_the_login_is_locked_even_with_the_right_one_and_opens_again_later()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-22 10:00:00'));
        for ($i = 0; $i < 5; $i++) {
          $this->login(['password' => 'wrong'.$i])->assertStatus(401);
        }
        $this->login()->assertStatus(429);
        // another address of the same email is locked too (the count is for the email as well)
        $this->login([], '10.0.0.99')->assertStatus(429);

        Carbon::setTestNow(Carbon::parse('2026-10-22 10:16:00'));
        $this->login()->assertOk();
    }

    public function test_a_session_is_needed_for_the_dashboard_and_the_token_of_a_hotel_does_not_open_it()
    {
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'STAFF-TOKEN', 1001, 'Admin');

        $this->getJson('/api/admin/me')->assertStatus(401);
        $this->authed('STAFF-TOKEN', 'GET', 'me')->assertStatus(401);
        $this->authed(str_repeat('a', 64), 'GET', 'me')->assertStatus(401);
        // and the session of an operator is no login of a hotel
        $this->getJson('/api/reservations/getUpcomingReservations?my_token='.$this->token(), ['X-Hotel' => 'alpha'])->assertStatus(401);
    }

    public function test_a_session_ends_after_the_hours_without_use_and_each_use_renews_it()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-22 08:00:00'));
        $token = $this->token();

        Carbon::setTestNow(Carbon::parse('2026-10-22 19:00:00'));   // 11 hours later: still good, and renewed
        $this->authed($token, 'GET', 'me')->assertOk();
        Carbon::setTestNow(Carbon::parse('2026-10-23 06:00:00'));   // 11 hours after its last use
        $this->authed($token, 'GET', 'me')->assertOk();
        Carbon::setTestNow(Carbon::parse('2026-10-23 19:00:00'));   // 13 hours without use
        $this->authed($token, 'GET', 'me')->assertStatus(401);
    }

    public function test_logout_ends_the_session()
    {
        $token = $this->token();
        $this->authed($token, 'POST', 'logout')->assertOk();
        $this->authed($token, 'GET', 'me')->assertStatus(401);
    }

    public function test_a_new_password_needs_the_old_one_is_long_enough_and_ends_the_other_sessions()
    {
        $one = $this->token();
        $two = $this->token();

        $this->authed($one, 'POST', 'password', ['old_password' => 'wrong', 'new_password' => 'another-long-password'])->assertStatus(422);
        $this->authed($one, 'POST', 'password', ['old_password' => $this->password, 'new_password' => 'short'])->assertStatus(422);
        $this->authed($one, 'POST', 'password', ['old_password' => $this->password, 'new_password' => 'another-long-password'])->assertOk();

        $this->authed($one, 'GET', 'me')->assertOk();
        $this->authed($two, 'GET', 'me')->assertStatus(401);
        $this->login()->assertStatus(401);
        $this->login(['password' => 'another-long-password'], '10.0.0.7')->assertOk();
    }

    // ---------------------------------------------------------------- the second step (optional)

    private function turnOnTheSecondStep(string $token): array
    {
        $setup = $this->authed($token, 'POST', '2fa/setup')->assertOk();
        $secret = $setup->json('secret');
        $this->assertStringStartsWith('otpauth://totp/GRMS%3Aowner%40example.test?secret='.$secret, $setup->json('uri'));
        $enable = $this->authed($token, 'POST', '2fa/enable', ['code' => Totp::code($secret, Totp::currentStep())])->assertOk();
        return [$secret, $enable->json('recovery_codes')];
    }

    public function test_the_code_of_an_authenticator_app_is_the_one_of_the_standard()
    {
        // the vectors of RFC 6238 (SHA-1, the secret "12345678901234567890" in base32)
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code($secret, intdiv(1111111109, 30)));
        $this->assertSame('050471', Totp::code($secret, intdiv(1111111111, 30)));
        $this->assertSame('005924', Totp::code($secret, intdiv(1234567890, 30)));
        $this->assertSame(intdiv(59, 30), Totp::verify($secret, '287082', 59));
        $this->assertNull(Totp::verify($secret, '287082', 59 + 120));
        $this->assertNull(Totp::verify($secret, 'abcdef', 59));
    }

    public function test_with_the_second_step_on_the_login_asks_for_the_code_and_a_wrong_one_is_refused()
    {
        [$secret] = $this->turnOnTheSecondStep($this->token());
        $this->assertTrue((bool) Operator::first()->totp_enabled);
        $this->assertNotSame($secret, DB::table('operators')->value('totp_secret'));   // kept encrypted

        // the password alone is not enough: the app asks for the code (that is not a wrong try)
        $this->login()->assertStatus(401)->assertJsonPath('second_step', true);
        $this->login(['code' => '000000'])->assertStatus(401)->assertJsonPath('second_step', false);

        // the code of the next 30 seconds: the one just used for the setup is not good again, so move on
        $next = Totp::code($secret, Totp::currentStep() + 1);
        $this->login(['code' => $next])->assertOk()->assertJsonPath('operator.two_factor', true);
    }

    public function test_a_code_is_good_once()
    {
        [$secret] = $this->turnOnTheSecondStep($this->token());
        $code = Totp::code($secret, Totp::currentStep() + 1);

        $this->login(['code' => $code])->assertOk();
        $this->login(['code' => $code], '10.0.0.8')->assertStatus(401);   // the same code again
    }

    public function test_a_recovery_code_opens_the_login_once_and_only_once()
    {
        [, $recovery] = $this->turnOnTheSecondStep($this->token());
        $this->assertCount(8, $recovery);

        $this->login(['code' => $recovery[0]])->assertOk();
        $this->login(['code' => $recovery[0]], '10.0.0.8')->assertStatus(401);
        $this->login(['code' => strtoupper($recovery[1])], '10.0.0.9')->assertOk();   // the case does not matter
        $this->assertStringNotContainsString(str_replace('-', '', $recovery[2]), (string) DB::table('operators')->value('recovery_codes'));   // only hashes are kept
    }

    public function test_the_second_step_is_turned_on_only_with_the_right_first_code_and_not_twice()
    {
        $token = $this->token();
        $this->authed($token, 'POST', '2fa/enable', ['code' => '123456'])->assertStatus(422);   // no setup yet
        $this->authed($token, 'POST', '2fa/setup')->assertOk();
        $this->authed($token, 'POST', '2fa/enable', ['code' => '000000'])->assertStatus(422);
        $this->assertFalse((bool) Operator::first()->totp_enabled);

        [$secret] = [Operator::first()->totp_secret];
        $this->authed($token, 'POST', '2fa/enable', ['code' => Totp::code($secret, Totp::currentStep())])->assertOk();
        $this->authed($token, 'POST', '2fa/setup')->assertStatus(409);
    }

    public function test_turning_it_off_needs_the_password_and_a_code()
    {
        [$secret] = $this->turnOnTheSecondStep($this->token());
        $session = $this->login(['code' => Totp::code($secret, Totp::currentStep() + 1)])->json('token');

        $this->authed($session, 'POST', '2fa/disable', ['password' => 'wrong', 'code' => Totp::code($secret, Totp::currentStep() + 1)])->assertStatus(422);
        $this->authed($session, 'POST', '2fa/disable', ['password' => $this->password, 'code' => '000000'])->assertStatus(422);
        $this->assertTrue((bool) Operator::first()->totp_enabled);

        Carbon::setTestNow(now()->addSeconds(60));   // the next code of the app
        $this->authed($session, 'POST', '2fa/disable', ['password' => $this->password, 'code' => Totp::code($secret, Totp::currentStep())])->assertOk();
        $this->assertFalse((bool) Operator::first()->totp_enabled);
        $this->login([], '10.0.0.5')->assertOk();   // the password alone opens it again
    }

    // ---------------------------------------------------------------- the command

    public function test_the_command_makes_an_operator_resets_a_password_and_turns_the_second_step_off()
    {
        Artisan::call('admin:create', ['email' => 'new@example.test', 'name' => 'New']);
        preg_match('/Password \(shown only now\): (\S+)/', Artisan::output(), $m);
        $this->assertGreaterThanOrEqual(20, strlen($m[1]));
        $this->login(['email' => 'new@example.test', 'password' => $m[1]])->assertOk();

        $this->assertSame(1, Artisan::call('admin:create', ['email' => 'new@example.test', 'name' => 'New']));   // exists
        $this->assertSame(1, Artisan::call('admin:create', ['email' => 'x@example.test', 'name' => 'X', '--password' => 'short']));

        Artisan::call('admin:create', ['email' => 'new@example.test', 'name' => 'New', '--reset' => true, '--password' => 'brand-new-password-1']);
        $this->assertSame(0, OperatorSession::where('operator_id', Operator::where('email', 'new@example.test')->value('id'))->count());
        $this->login(['email' => 'new@example.test', 'password' => $m[1]], '10.0.0.3')->assertStatus(401);

        // a lost phone and no recovery codes: the second step is turned off by the command
        [$secret] = $this->turnOnTheSecondStep($this->token());
        Artisan::call('admin:create', ['email' => 'owner@example.test', 'name' => 'x', '--no-second-step' => true]);
        $this->assertFalse((bool) Operator::where('email', 'owner@example.test')->value('totp_enabled'));
        $this->login([], '10.0.0.4')->assertOk();
    }
}
