<?php

namespace Tests\Feature;

use App\Jobs\SendGuestOtp;
use App\Jobs\SendGuestSms;
use App\Services\AuthenticaService;
use App\Services\SmsService;
use App\Support\PhoneNumber;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The password of a reservation reaches the guest by SMS and by WhatsApp: when it is sent, to which number, and what is written down when the provider refuses.
 */
class GuestMessagesTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        config([
          'services.sms.token' => 'SMS-TOKEN', 'services.sms.url' => 'https://sms.example.test/messages',
          'services.authentica.key' => 'AUTH-KEY', 'services.authentica.url' => 'https://otp.example.test/send',
        ]);
        $this->hotel = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'T-alpha', 1001, 'Reception');
    }

    private function reserve(int $roomNumber, string $mobile, int $guestControl = 1)
    {
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);
        $room = $this->makeRoom($this->hotel, $roomNumber);
        $client = $this->makeClient($this->hotel, $mobile);
        return $this->postJson('/api/reservations/addRoomReservation', [
          'room_id' => $room->id, 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => $mobile, 'id_type' => 'ID', 'id_number' => '123',
          'start_date' => date('Y-m-d'), 'nights' => 2, 'multi_rooms' => 0, 'add_rooms_ids' => 0, 'client_id' => $client->id, 'guest_control' => $guestControl, 'my_token' => 'T-alpha',
        ], ['X-Hotel' => 'alpha']);
    }

    // ------------------------------------------------------------------ when

    public function test_nothing_is_sent_while_the_guest_app_of_the_hotel_is_off()
    {
        Queue::fake();
        $this->assertSame(0, (int) DB::table('projectsvariables')->value('GuestApp'));   // a new hotel starts with it off

        $this->reserve(101, '0500000001')->assertJsonPath('result', 'success');

        Queue::assertNotPushed(SendGuestSms::class);
        Queue::assertNotPushed(SendGuestOtp::class);
    }

    public function test_both_messages_are_sent_when_the_guest_app_is_on_and_the_reservation_asks_for_it()
    {
        Queue::fake();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);

        $this->reserve(101, '0500000001')->assertJsonPath('result', 'success');

        Queue::assertPushed(SendGuestSms::class, 1);
        Queue::assertPushed(SendGuestOtp::class, 1);
    }

    public function test_the_hotel_turns_the_guest_app_on_from_the_settings_of_the_app()
    {
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);
        $this->postJson('/api/reservations/setGuestAppActive', ['new_status' => 1, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');

        $this->assertSame(1, (int) DB::table('projectsvariables')->value('GuestApp'));
    }

    // ------------------------------------------------------------------ to which number

    public function test_the_numbers_are_sent_with_the_country_code()
    {
        $this->assertSame('966512345678', PhoneNumber::digits('0512345678'));
        $this->assertSame('963912345678', PhoneNumber::digits('0912345678'));
        $this->assertSame('966512345678', PhoneNumber::digits('+966512345678'));
        $this->assertSame('966512345678', PhoneNumber::digits('00966512345678'));
        $this->assertSame('966512345678', PhoneNumber::digits('966512345678'));
        $this->assertSame('+966512345678', PhoneNumber::international('0512345678'));
        $this->assertSame('+963912345678', PhoneNumber::international('0912345678'));
        $this->assertSame('+966512345678', PhoneNumber::international('966 51 234 5678'));
    }

    public function test_the_sms_goes_to_the_international_number_unless_the_hotel_wants_the_local_one()
    {
        Http::fake(['*' => Http::response(['messageId' => 1], 201)]);

        Tenant::runAs($this->hotel, fn () => app(SmsService::class)->send('0512345678', 'x'));
        Http::assertSent(fn (Request $r) => $r['recipients'] === ['966512345678']);

        config(['services.sms.number_format' => 'local']);
        Tenant::runAs($this->hotel, fn () => app(SmsService::class)->send('0512345678', 'x'));
        Http::assertSent(fn (Request $r) => $r['recipients'] === ['0512345678']);
    }

    // ------------------------------------------------------------------ what is written down when the provider refuses

    public function test_a_refused_sms_is_written_in_the_log_without_the_token()
    {
        Http::fake(['*' => Http::response(['message' => 'Invalid authorization token'], 401)]);
        Log::spy();

        $answer = Tenant::runAs($this->hotel, fn () => app(SmsService::class)->send('0512345678', 'x'));

        $this->assertSame(['message' => 'Invalid authorization token'], $answer);
        Log::shouldHaveReceived('error')->withArgs(function ($message) {
          return strpos($message, 'SMS refused by the provider') === 0 && strpos($message, 'HTTP 401') !== false
            && strpos($message, 'Invalid authorization token') !== false && strpos($message, 'SMS-TOKEN') === false;
        })->once();
    }

    public function test_a_refused_whatsapp_code_is_written_in_the_log_without_the_key()
    {
        Http::fake(['*' => Http::response(['errors' => 'phone invalid'], 422)]);
        Log::spy();

        Tenant::runAs($this->hotel, fn () => app(AuthenticaService::class)->sendOtp('1234', '0512345678'));

        Log::shouldHaveReceived('error')->withArgs(function ($message) {
          return strpos($message, 'WhatsApp code refused by Authentica') === 0 && strpos($message, 'HTTP 422') !== false && strpos($message, 'AUTH-KEY') === false;
        })->once();
    }

    public function test_the_test_command_shows_what_the_provider_answered()
    {
        $run = function (array $arguments) {
          $code = Artisan::call('sms:test', $arguments);
          return [$code, Artisan::output()];
        };

        Http::fake(['*' => Http::response(['messageId' => 77], 201)]);
        [$code, $output] = $run(['hotel' => 'alpha', 'mobile' => '0512345678']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString('to: 966512345678', $output);
        $this->assertStringContainsString('HTTP 201', $output);

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => Http::response(['message' => 'no balance'], 403)]);
        [$code, $output] = $run(['hotel' => 'alpha', 'mobile' => '0512345678']);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('HTTP 403', $output);

        config(['services.sms.token' => null]);
        [$code, $output] = $run(['hotel' => 'alpha', 'mobile' => '0512345678']);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('Nothing was sent', $output);

        [$code] = $run(['hotel' => 'nobody', 'mobile' => '0512345678']);
        $this->assertSame(1, $code);
    }
}
