<?php

namespace Tests\Feature;

use App\Jobs\SendGuestSms;
use App\Models\Booking;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The guest logs in with the mobile and the code of the SMS and gets a token that lasts as long as the stay (also an extended one).
 */
class GuestAccessTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;
    private $other;
    private $booking;
    private $otherBooking;
    private $code = '123456';

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        Cache::flush();
        config(['tokens.modes.guest' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeHotel('beta')->createDefaultSettings();
        $this->makeStaff($this->hotel, 'STAFF-TOKEN', 1001, 'Reception');
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->other = $this->makeRoom($this->hotel, 102);
        DB::table('rooms')->where('id', $this->room->id)->update(['LockName' => 'lock-101']);
        DB::table('rooms')->where('id', $this->other->id)->update(['LockName' => 'lock-102']);
        $this->booking = $this->makeBooking($this->room, '0500000001', $this->code);
        $this->otherBooking = $this->makeBooking($this->other, '0500000002', '654321');
    }

    private function makeBooking($room, string $mobile, string $code, string $start = null, string $end = null): Booking
    {
        $client = $this->makeClient($this->hotel, $mobile);
        return Tenant::runAs($this->hotel, function () use ($room, $client, $mobile, $code, $start, $end) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => $room->RoomNumber, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => $start ?: now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => $end ?: now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => $mobile, 'password' => password_hash($code, PASSWORD_DEFAULT),
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          DB::table('rooms')->where('id', $room->id)->update(['ReservationNumber' => $b->id]);
          return $b;
        });
    }

    private function login(string $mobile = '0500000001', ?string $code = null, string $hotel = 'alpha')
    {
        return $this->postJson('/api/reservations/login', ['mobile' => $mobile, 'password' => $code ?? $this->code], ['X-Hotel' => $hotel]);
    }

    private function validity(string $token, ?int $reservationId = null, string $hotel = 'alpha')
    {
        return $this->postJson('/api/reservations/checkReservationValidity', ['reservation_id' => $reservationId ?? $this->booking->id, 'my_token' => $token], ['X-Hotel' => $hotel]);
    }

    public function test_the_guest_logs_in_with_the_code_and_gets_a_token_for_his_stay()
    {
        $response = $this->login()->assertOk();

        $this->assertNotEmpty($response->json('token'));
        $this->assertSame($this->booking->id, $response->json('reservation.id'));
        // the hash of the code is never sent
        $this->assertArrayNotHasKey('password', $response->json('reservation'));
        $this->assertCount(1, $response->json('rooms'));
        $this->assertNotEmpty($response->json('ends_at'));
        $this->assertSame(1, DB::table('personal_access_tokens')->where('tokenable_type', Booking::class)->count());

        $this->validity($response->json('token'))->assertOk();
    }

    public function test_a_guest_works_on_his_own_reservation_and_rooms_only()
    {
        $token = $this->login()->json('token');

        $this->validity($token, $this->otherBooking->id)->assertStatus(403);
        $this->postJson('/api/reservations/checkReservationValidity', ['reservation_id' => $this->booking->id], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->validity('guess')->assertStatus(401);
        // the token of a guest of one hotel is nothing in another
        $this->validity($token, $this->booking->id, 'beta')->assertStatus(401);
        // and a guest is not staff
        $this->getJson('/api/reservations/getServiceUsers?my_token='.$token, ['X-Hotel' => 'alpha'])->assertStatus(401);
        // nor staff a guest: the routes of the guest do not take a staff token
        $this->validity('STAFF-TOKEN')->assertStatus(401);
    }

    public function test_a_wrong_code_or_an_unknown_mobile_get_the_same_answer()
    {
        $wrong = $this->login('0500000001', '000000')->assertStatus(401);
        $unknown = $this->login('0599999999', '000000')->assertStatus(401);
        $this->assertSame($wrong->json('error'), $unknown->json('error'));
        // the code of another guest does not open this reservation
        $this->login('0500000001', '654321')->assertStatus(401);
        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_type', Booking::class)->count());
    }

    public function test_after_a_few_wrong_codes_the_login_is_locked_for_a_while()
    {
        for ($i = 0; $i < config('tokens.guest_login_attempts'); $i++) {
          $this->login('0500000001', '000000')->assertStatus(401);
        }
        // even the right code is refused now
        $this->login()->assertStatus(429);
        // another mobile is not locked
        $this->login('0500000002', '654321')->assertOk();

        $this->travel(config('tokens.guest_login_lock_minutes') + 1)->minutes();
        $this->login()->assertOk();
    }

    public function test_a_right_code_clears_the_wrong_ones()
    {
        for ($i = 0; $i < config('tokens.guest_login_attempts') - 1; $i++) {
          $this->login('0500000001', '000000')->assertStatus(401);
        }
        $this->login()->assertOk();
        for ($i = 0; $i < config('tokens.guest_login_attempts') - 1; $i++) {
          $this->login('0500000001', '000000')->assertStatus(401);
        }
        $this->login()->assertOk();
    }

    public function test_the_guest_can_not_log_in_before_the_stay_after_it_or_after_checkout()
    {
        $future = $this->makeBooking($this->makeRoom($this->hotel, 201), '0500000003', '111111', now()->addDays(3)->toDateString(), now()->addDays(5)->toDateString());
        $past = $this->makeBooking($this->makeRoom($this->hotel, 202), '0500000004', '222222', now()->subDays(5)->toDateString(), now()->subDays(2)->toDateString());
        $out = $this->makeBooking($this->makeRoom($this->hotel, 203), '0500000005', '333333');
        DB::table('bookings')->where('id', $out->id)->update(['Status' => 0]);

        $this->login('0500000003', '111111')->assertStatus(401);
        $this->login('0500000004', '222222')->assertStatus(401);
        $this->login('0500000005', '333333')->assertStatus(401);
    }

    public function test_the_token_follows_the_stay_it_ends_with_it_and_goes_on_when_the_stay_is_extended()
    {
        $token = $this->login()->json('token');
        $this->validity($token)->assertOk();

        // the stay ends: the same token is refused
        $this->travel(4)->days();
        $this->validity($token)->assertStatus(401);

        // reception extends the stay: the token of the guest works again, nothing to renew
        DB::table('bookings')->where('id', $this->booking->id)->update(['EndDate' => now()->addDays(3)->toDateString()]);
        $this->validity($token)->assertOk();
    }

    public function test_the_token_stops_at_checkout()
    {
        $token = $this->login()->json('token');
        DB::table('bookings')->where('id', $this->booking->id)->update(['Status' => 0]);

        $this->validity($token)->assertStatus(401);
    }

    public function test_the_end_of_the_stay_is_the_checkout_time_of_the_hotel_in_its_time_zone()
    {
        DB::table('hotels')->where('id', $this->hotel->id)->update(['timezone' => 'Asia/Riyadh']);
        \App\Models\Hotel::find($this->hotel->id)->touch();
        DB::table('projectsvariables')->update(['CheckoutTime' => '14:00:00']);
        $booking = Tenant::runAs(\App\Models\Hotel::find($this->hotel->id), function () {
          return Booking::find($this->booking->id);
        });
        DB::table('bookings')->where('id', $booking->id)->update(['EndDate' => '2030-05-10']);

        $ends = Tenant::runAs(\App\Models\Hotel::find($this->hotel->id), function () use ($booking) {
          return Booking::find($booking->id)->endsAt();
        });
        $this->assertSame('2030-05-10 14:00:00', $ends->setTimezone('Asia/Riyadh')->format('Y-m-d H:i:s'));
    }

    public function test_a_guest_opens_the_lock_of_his_own_room_only()
    {
        $token = $this->login()->json('token');
        $call = function ($route, $data) {
          return $this->postJson('/api/roomsManagement/'.$route, $data, ['X-Hotel' => 'alpha']);
        };

        $call('getTuyaTicket', ['token' => 'ACCESS', 'device_id' => 'lock-101', 'time' => 1, 'signed' => 'x', 'my_token' => $token])->assertOk();
        $call('getTuyaTicket', ['token' => 'ACCESS', 'device_id' => 'lock-102', 'time' => 1, 'signed' => 'x', 'my_token' => $token])->assertStatus(403);
        $call('unlockWithoutPassword', ['token' => 'ACCESS', 'device_id' => 'lock-102', 'ticket_id' => 't', 'my_token' => $token])->assertStatus(403);
        $call('addClientDoorOpen', ['room_id' => $this->other->id, 'my_token' => $token])->assertStatus(403);
        $call('addClientDoorOpenRecord', ['room_id' => $this->room->id, 'client_id' => $this->otherBooking->ClientId, 'my_token' => $token])->assertStatus(403);
        $call('getTuyaTicket', ['token' => 'ACCESS', 'device_id' => 'lock-101', 'time' => 1, 'signed' => 'x'])->assertStatus(401);

        // the staff keep them
        $this->assertNotContains($call('getTuyaTicket', ['token' => 'ACCESS', 'device_id' => 'lock-102', 'time' => 1, 'signed' => 'x', 'my_token' => 'STAFF-TOKEN'])->status(), [401, 403]);
    }

    public function test_the_guest_asks_for_a_new_code_and_the_old_one_stops()
    {
        Queue::fake();
        $answers = [];
        $answers[] = $this->postJson('/api/reservations/resendGuestCode', ['mobile' => '0500000001'], ['X-Hotel' => 'alpha'])->assertOk()->json();
        $answers[] = $this->postJson('/api/reservations/resendGuestCode', ['mobile' => '0599999999'], ['X-Hotel' => 'alpha'])->assertOk()->json();

        $this->assertSame($answers[0], $answers[1]);   // nothing tells a known mobile from an unknown one
        Queue::assertPushed(SendGuestSms::class, 1);
        $this->login()->assertStatus(401);

        // the new code is the one in the job
        $job = Queue::pushedJobs()[SendGuestSms::class][0]['job'];
        $this->login('0500000001', $job->password)->assertOk();
    }

    public function test_a_new_code_can_be_asked_a_few_times_an_hour_only()
    {
        Queue::fake();
        for ($i = 0; $i < 6; $i++) {
          $this->postJson('/api/reservations/resendGuestCode', ['mobile' => '0500000001'], ['X-Hotel' => 'alpha'])->assertOk();
        }
        Queue::assertPushed(SendGuestSms::class, 3);
    }

    public function test_the_old_links_and_the_login_by_reservation_number_are_gone()
    {
        $this->postJson('/api/reservations/guestLogin', ['number' => $this->booking->id], ['X-Hotel' => 'alpha'])->assertStatus(404);
        $this->get('/guest/car?number='.$this->booking->id, ['X-Hotel' => 'alpha'])->assertStatus(404);
        $this->get('/api/reservations/car?number='.$this->booking->id, ['X-Hotel' => 'alpha'])->assertStatus(404);
    }
}
