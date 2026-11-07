<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Serverdevice;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The reads: who may call them, and what a room or a guest may ask for.
 */
class ReadAccessTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;
    private $other;
    private $booking;
    private $otherBooking;
    private $tokens = [];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.room' => 'enforce', 'tokens.modes.device' => 'enforce', 'tokens.modes.guest' => 'enforce', 'tokens.modes.facility' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'STAFF', 1001, 'Cleanup');
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->other = $this->makeRoom($this->hotel, 102);
        $this->booking = $this->makeBooking($this->room, '0500000001');
        $this->otherBooking = $this->makeBooking($this->other, '0500000002');

        $service = app(TokenService::class);
        $this->tokens = Tenant::runAs($this->hotel, function () use ($service) {
          $device = new Serverdevice();
          $device->name = 'First';
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return [
            'staff' => 'STAFF',
            'device' => $service->issueDeviceToken($device)['token'],
            'room' => $service->issueRoomToken($this->room)['token'],
            'guest' => $service->issueGuestToken($this->booking),
          ];
        });
    }

    private function makeBooking($room, string $mobile): Booking
    {
        $client = $this->makeClient($this->hotel, $mobile);
        return Tenant::runAs($this->hotel, function () use ($room, $client, $mobile) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => $room->RoomNumber, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => $mobile, 'password' => password_hash('123456', PASSWORD_DEFAULT),
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          DB::table('rooms')->where('id', $room->id)->update(['ReservationNumber' => $b->id, 'token' => 'FCM-SECRET']);
          return $b;
        });
    }

    private function status(string $verb, string $uri, string $kind = null, array $data = []): int
    {
        if ($kind !== null) {
          $data['my_token'] = $this->tokens[$kind];
        }
        return $this->json($verb, $uri, $data, ['X-Hotel' => 'alpha'])->status();
    }

    public function test_the_structure_of_the_hotel_is_read_by_every_app_with_its_token()
    {
        foreach (['/api/roomsManagement/getbuildings', '/api/roomsManagement/getfloors', '/api/roomsManagement/getRoomTypes', '/api/roomsManagement/getProjectVariables',
                  '/api/elevator/getElevators', '/api/elevator/getElevatorsForApp', '/api/elevator/getElevatorFloors'] as $uri) {
          $this->assertSame(401, $this->status('GET', $uri), $uri);
          $this->assertSame(401, $this->status('GET', $uri, null, ['my_token' => 'guess']), $uri);
          foreach (array_keys($this->tokens) as $kind) {
            $this->assertNotContains($this->status('GET', $uri, $kind), [401, 403], "$uri with $kind");
          }
        }
    }

    public function test_the_secrets_of_the_settings_and_the_push_token_of_a_room_are_never_sent()
    {
        $settings = $this->getJson('/api/roomsManagement/getProjectVariables?my_token=STAFF', ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertArrayNotHasKey('projectPassword', $settings->json());
        $this->assertArrayNotHasKey('TuyaClientSecret', $settings->json());

        $room = $this->postJson('/api/roomsManagement/getRoomByNumber', ['room_number' => 101, 'my_token' => 'STAFF'], ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertSame(101, (int) $room->json('RoomNumber'));
        $this->assertArrayNotHasKey('token', $room->json());
        $this->assertStringNotContainsString('FCM-SECRET', $this->getJson('/api/roomsManagement/getRooms?my_token=STAFF', ['X-Hotel' => 'alpha'])->getContent());
    }

    public function test_the_lists_of_all_the_rooms_are_for_staff_and_control_devices_only()
    {
        foreach (['getRooms', 'getSuites'] as $route) {
          $uri = '/api/roomsManagement/'.$route;
          $this->assertSame(401, $this->status('GET', $uri));
          $this->assertNotContains($this->status('GET', $uri, 'staff'), [401, 403]);
          $this->assertNotContains($this->status('GET', $uri, 'device'), [401, 403]);
          $this->assertSame(401, $this->status('GET', $uri, 'room'));
          $this->assertSame(401, $this->status('GET', $uri, 'guest'));
        }
    }

    public function test_a_room_and_a_guest_ask_for_their_own_room_and_reservation_only()
    {
        $room = '/api/roomsManagement/getRoomByNumber';
        $this->assertSame(401, $this->status('POST', $room, null, ['room_number' => 101]));
        foreach (['room', 'guest', 'staff', 'device'] as $kind) {
          $this->assertSame(200, $this->status('POST', $room, $kind, ['room_number' => 101]), "own room, $kind");
        }
        foreach (['room', 'guest'] as $kind) {
          $this->assertSame(403, $this->status('POST', $room, $kind, ['room_number' => 102]), "other room, $kind");
        }

        $booking = '/api/reservations/getRoomReservation';
        foreach (['room', 'guest', 'staff', 'device'] as $kind) {
          $this->assertSame(200, $this->status('POST', $booking, $kind, ['room_number' => 101, 'reservation_id' => $this->booking->id]), "own reservation, $kind");
        }
        foreach (['room', 'guest'] as $kind) {
          $this->assertSame(403, $this->status('POST', $booking, $kind, ['room_number' => 102, 'reservation_id' => $this->otherBooking->id]), "other reservation, $kind");
        }

        $rooms = '/api/roomsManagement/getReservationRooms';
        $this->assertSame(200, $this->status('POST', $rooms, 'guest', ['reservation_id' => $this->booking->id]));
        $this->assertSame(200, $this->status('POST', $rooms, 'room', ['reservation_id' => $this->booking->id]));
        $this->assertSame(403, $this->status('POST', $rooms, 'guest', ['reservation_id' => $this->otherBooking->id]));
        $this->assertSame(403, $this->status('POST', $rooms, 'room', ['reservation_id' => $this->otherBooking->id]));
    }

    public function test_a_reservation_read_never_sends_the_hash_of_the_code()
    {
        $response = $this->postJson('/api/reservations/getRoomReservation', ['room_number' => 101, 'reservation_id' => $this->booking->id, 'my_token' => 'STAFF'], ['X-Hotel' => 'alpha'])->assertOk();

        $this->assertSame('success', $response->json('result'));
        $this->assertArrayNotHasKey('password', $response->json('reservation'));
    }

    public function test_the_signing_helper_is_for_a_logged_in_app_only()
    {
        $data = ['value' => 'abc', 'key' => 'k'];
        $this->assertSame(401, $this->status('POST', '/api/roomsManagement/hmacSha265', null, $data));
        $this->assertSame(200, $this->status('POST', '/api/roomsManagement/hmacSha265', 'guest', $data));
    }

    public function test_no_route_of_the_controllers_is_left_open_except_those_on_the_list_of_open_routes()
    {
        $ledger = require base_path('tests/ledgers/open-routes.php');
        $this->assertSame([], $ledger['pending'], 'every route is protected or listed as public on purpose');
    }
}
