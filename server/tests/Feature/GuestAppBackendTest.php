<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\GoogleServiceAccount;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * What the guest app needs from the server after the login: a Firebase token for his own rooms, the rating of the stay, the service order of his room.
 */
class GuestAppBackendTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;
    private $other;
    private $booking;
    private $file;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);
        Cache::flush();
        config(['tokens.modes.guest' => 'enforce', 'tokens.modes.room' => 'enforce', 'tokens.modes.device' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'STAFF-TOKEN', 1001, 'Reception');
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->other = $this->makeRoom($this->hotel, 102);
        DB::table('rooms')->whereIn('id', [$this->room->id, $this->other->id])->update(['roomStatus' => 2]);
        $this->booking = $this->makeBooking($this->room, '0500000001', '123456');
        $this->makeBooking($this->other, '0500000002', '654321');
        $this->useServiceAccount();
    }

    protected function tearDown(): void
    {
        if ($this->file) {
          @unlink(storage_path('app/'.$this->file));
        }
        parent::tearDown();
    }

    private function useServiceAccount()
    {
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $privateKey, null, $options);
        @unlink($config);
        $this->file = 'json/guest-token-test-'.uniqid().'.json';
        File::ensureDirectoryExists(storage_path('app/json'));
        file_put_contents(storage_path('app/'.$this->file), json_encode([
          'project_id' => 'demo-project', 'client_email' => 'firebase-adminsdk@demo-project.iam.gserviceaccount.com',
          'private_key' => $privateKey, 'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.firebase.credentials_file' => $this->file]);
        app()->forgetInstance(GoogleServiceAccount::class);
    }

    private function makeBooking($room, string $mobile, string $code): Booking
    {
        $client = $this->makeClient($this->hotel, $mobile);
        return Tenant::runAs($this->hotel, function () use ($room, $client, $mobile, $code) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => $room->RoomNumber, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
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

    private function token(string $mobile = '0500000001', string $code = '123456'): string
    {
        return $this->postJson('/api/reservations/login', ['mobile' => $mobile, 'password' => $code], ['X-Hotel' => 'alpha'])->json('token');
    }

    private function send(string $path, array $data, ?string $token, string $verb = 'postJson')
    {
        $data = $data + ($token ? ['my_token' => $token] : []);
        if ($verb === 'getJson') {
          return $this->getJson('/api/reservations/'.$path.'?'.http_build_query($data), ['X-Hotel' => 'alpha']);
        }
        return $this->postJson('/api/reservations/'.$path, $data, ['X-Hotel' => 'alpha']);
    }

    private function claims(string $jwt): array
    {
        $payload = explode('.', $jwt)[1];
        return json_decode(base64_decode(strtr($payload, '-_', '+/')), true)['claims'];
    }

    // ------------------------------------------------------------------ Firebase

    public function test_the_guest_gets_a_firebase_token_for_his_rooms_only()
    {
        $answer = $this->send('guestFirebaseToken', [], $this->token())->assertOk()->assertJsonPath('result', 'success');
        $claims = $this->claims($answer->json('token'));

        $this->assertSame('guest', $claims['kind']);
        $this->assertSame($this->hotel->firebase_prefix, $claims['hotel']);
        $this->assertSame(['101' => true, 'R101' => true, 'S101' => true], $claims['rooms']);
        $this->assertGreaterThan(time() * 1000, $claims['until']);
        $this->assertLessThanOrEqual((time() + 3601) * 1000, $claims['until']);
    }

    public function test_a_guest_of_a_whole_suite_gets_his_rooms_and_the_suite_but_not_a_room_that_has_the_number_of_the_suite()
    {
        // suite 301 is made of the rooms 101 and 102 (booked as one stay); there is also a room 301 that is somebody else's
        $this->makeRoom($this->hotel, 301);
        $client = $this->makeClient($this->hotel, '0500000077');
        $booking = Tenant::runAs($this->hotel, function () use ($client) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => 301, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 2, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Sara', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => '0500000077', 'password' => password_hash('777777', PASSWORD_DEFAULT),
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          return $b;
        });
        DB::table('rooms')->whereIn('id', [$this->room->id, $this->other->id])->update(['ReservationNumber' => $booking->id, 'SuiteStatus' => 2]);

        $jwt = $this->send('guestFirebaseToken', [], $this->token('0500000077', '777777'))->assertOk()->json('token');
        $rooms = $this->claims($jwt)['rooms'];

        $this->assertSame(['Suite301', 'S301', '101', 'R101', 'S101', '102', 'R102', 'S102'], array_map('strval', array_keys($rooms)));
        $this->assertArrayNotHasKey('301', $rooms);
        $this->assertArrayNotHasKey('R301', $rooms);
    }

    public function test_the_firebase_token_needs_a_guest_token_and_stops_when_the_stay_is_over()
    {
        $this->send('guestFirebaseToken', [], null)->assertStatus(401);
        $this->send('guestFirebaseToken', [], 'STAFF-TOKEN')->assertStatus(401);

        $token = $this->token();
        DB::table('bookings')->where('id', $this->booking->id)->update(['Status' => 0]);
        $this->send('guestFirebaseToken', [], $token)->assertStatus(401);
    }

    // ------------------------------------------------------------------ rating

    public function test_the_guest_rates_his_stay_and_the_staff_reads_the_average()
    {
        $token = $this->token();
        $this->send('rateStay', ['rating' => 4], $token)->assertOk()->assertJsonPath('rating', 4);
        $this->send('rateStay', ['rating' => 5], $token)->assertOk();   // he can change it
        $this->assertEquals(5, DB::table('bookings')->where('id', $this->booking->id)->value('Rating'));

        $this->send('rateStay', ['rating' => 7], $token)->assertStatus(422);
        $this->send('rateStay', ['rating' => 0], $token)->assertStatus(422);
        $this->send('rateStay', ['rating' => 3], null)->assertStatus(401);

        $other = $this->token('0500000002', '654321');
        $this->send('rateStay', ['rating' => 3], $other)->assertOk();

        $from = now()->toDateString();
        $to = now()->addDays(5)->toDateString();
        $this->send('getAverageRating', ['start_date' => $from, 'end_date' => $to], 'STAFF-TOKEN', 'getJson')
          ->assertOk()->assertJsonPath('average', 4)->assertJsonPath('count', 2);
        $this->send('getAverageRating', ['start_date' => $from, 'end_date' => $to], $token, 'getJson')->assertStatus(401);
        $this->send('getAverageRating', ['start_date' => $to, 'end_date' => $from], 'STAFF-TOKEN', 'getJson')->assertStatus(422);
    }

    // ------------------------------------------------------------------ room service

    public function test_the_guest_orders_and_cancels_room_service_for_his_own_room_only()
    {
        $token = $this->token();
        $this->send('addRoomServiceOrderRoomDevice', ['room_id' => $this->room->id, 'order' => 'two towels'], $token)->assertOk()->assertJsonPath('result', 'success');
        $this->assertSame(1, DB::table('serviceorders')->where('roomNumber', 101)->where('status', 0)->count());

        $this->send('addRoomServiceOrderRoomDevice', ['room_id' => $this->other->id, 'order' => 'x'], $token)->assertStatus(403);
        $this->send('cancelServiceOrderControlDevice1', ['room_id' => $this->other->id, 'order_type' => 'RoomService'], $token)->assertStatus(403);

        $this->send('cancelServiceOrderControlDevice1', ['room_id' => $this->room->id, 'order_type' => 'RoomService'], $token)->assertOk();
        $this->assertSame(0, DB::table('serviceorders')->where('roomNumber', 101)->count());
    }

    // ------------------------------------------------------------------ the barriers of the parking

    public function test_a_guest_may_open_the_barriers_of_the_parking_but_not_any_lock()
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
          '*googleapis.com/*' => Http::response(['access_token' => 'x', 'expires_in' => 3600]),
          '*firebaseio.com/*DevicesData.json*' => Http::response(['Parking1' => ['B1Parking1Barrier1' => ['id' => 'barrier-1'], 'B1Parking1Barrier2' => ['id' => 'barrier-2']]]),
          '*firebaseio.com/*' => Http::response(['ok' => true]),
          '*' => Http::response(['success' => true, 'result' => ['ticket_id' => 't']]),
        ]);
        config(['services.firebase.database_url' => 'https://demo-default-rtdb.firebaseio.com']);
        $token = $this->token();
        $ticket = function ($device) use ($token) {
          return $this->postJson('/api/roomsManagement/getTuyaTicket', ['token' => 'tuya', 'device_id' => $device, 'my_token' => $token], ['X-Hotel' => 'alpha']);
        };
        $ticket('barrier-2')->assertOk();
        $ticket('some-other-lock')->assertStatus(403);
    }

    // ------------------------------------------------------------------ the check of the stay when the page is opened again

    public function test_the_guest_is_not_sent_out_on_the_first_night_because_the_server_clock_is_behind_the_hotel()
    {
        $this->hotel->timezone = 'Asia/Riyadh';
        $this->hotel->save();
        // 01:00 on the 19th in the hotel is 22:00 on the 18th for the server
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-10-18 22:00:00', 'UTC'));
        DB::table('bookings')->where('id', $this->booking->id)->update(['StartDate' => '2026-10-19', 'EndDate' => '2026-10-21']);
        date_default_timezone_set('UTC');

        $token = $this->token();
        $this->assertNotNull($token);
        $this->send('checkReservationValidity', ['reservation_id' => $this->booking->id], $token)->assertOk()->assertJsonPath('code', 1);

        // the stay ends at the checkout time of the hotel
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::parse('2026-10-21 12:00:00', 'UTC'));   // 15:00 in the hotel, checkout is 14:00
        $this->send('checkReservationValidity', ['reservation_id' => $this->booking->id], $token)->assertStatus(401);
        \Illuminate\Support\Carbon::setTestNow();
    }

    // ------------------------------------------------------------------ a reservation that waits for its day

    public function test_a_guest_of_an_upcoming_reservation_sees_its_data_and_controls_nothing_until_it_is_active()
    {
        // the second booking: arrives in three days, the room is not occupied
        $client = $this->makeClient($this->hotel, '0500000009');
        $upcoming = Tenant::runAs($this->hotel, function () use ($client) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => 102, 'ClientId' => $client->id, 'Status' => Booking::UPCOMING, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->addDays(3)->toDateString(), 'Nights' => 2, 'EndDate' => now()->addDays(5)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Sara', 'ClientLastName' => 'Nour', 'IdType' => 'ID', 'IdNumber' => '2', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => '0500000009', 'password' => password_hash('777777', PASSWORD_DEFAULT),
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          return $b;
        });
        DB::table('rooms')->where('id', $this->other->id)->update(['ReservationNumber' => 0, 'roomStatus' => 1]);

        $login = $this->postJson('/api/reservations/login', ['mobile' => '0500000009', 'password' => '777777'], ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertSame('upcoming', $login->json('stage'));
        $this->assertSame([102], collect($login->json('rooms'))->pluck('RoomNumber')->all());
        $token = $login->json('token');

        // the data: yes
        $this->send('checkReservationValidity', ['reservation_id' => $upcoming->id], $token)->assertOk()->assertJsonPath('stage', 'upcoming');
        // the settings of the hotel (name, logo): yes; the buildings, lifts and parkings: no
        $this->getJson('/api/roomsManagement/getProjectVariables?my_token='.$token, ['X-Hotel' => 'alpha'])->assertOk();
        $this->getJson('/api/roomsManagement/getbuildings?my_token='.$token, ['X-Hotel' => 'alpha'])->assertStatus(403);
        // the controls: no
        $this->send('guestFirebaseToken', [], $token)->assertStatus(403);
        $this->send('rateStay', ['rating' => 5], $token)->assertStatus(403);
        $this->send('addRoomServiceOrderRoomDevice', ['room_id' => $this->other->id, 'order' => 'x'], $token)->assertStatus(403);
        // a wrong code is a wrong code
        $this->postJson('/api/reservations/login', ['mobile' => '0500000009', 'password' => '000000'], ['X-Hotel' => 'alpha'])->assertStatus(401);

        // the day comes: the same token opens the controls
        $this->postJson('/api/reservations/activateReservation', ['reservation_id' => $upcoming->id, 'my_token' => 'STAFF-TOKEN'], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');
        $this->send('checkReservationValidity', ['reservation_id' => $upcoming->id], $token)->assertOk()->assertJsonPath('stage', 'active');
        $this->send('guestFirebaseToken', [], $token)->assertOk()->assertJsonPath('result', 'success');
    }

    public function test_a_stay_that_is_on_is_reported_as_active_at_the_login()
    {
        $this->assertSame('active', $this->postJson('/api/reservations/login', ['mobile' => '0500000001', 'password' => '123456'], ['X-Hotel' => 'alpha'])->json('stage'));
    }
}
