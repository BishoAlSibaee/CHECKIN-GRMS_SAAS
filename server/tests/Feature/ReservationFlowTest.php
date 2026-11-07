<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\HotelIntegration;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\Serviceemployee;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * A reservation made through the real endpoint, with Firebase and the other
 * external services faked.
 */
class ReservationFlowTest extends TestCase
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
        foreach ([$this->alpha, $this->beta] as $hotel) {
          $hotel->createDefaultSettings();
          $this->makeStaff($hotel, 'T-'.$hotel->slug);
        }
    }

    private function request($hotel, $room, $client, array $extra = [])
    {
        return $this->postJson('/api/reservations/addRoomReservation', array_merge([
          'room_id' => $room->id,
          'first_name' => 'Ali',
          'last_name' => 'Omar',
          'mobile' => '0500000001',
          'id_type' => 'ID',
          'id_number' => '123456',
          'start_date' => date('Y-m-d'),
          'nights' => 2,
          'multi_rooms' => 0,
          'add_rooms_ids' => 0,
          'client_id' => $client->id,
          'guest_control' => 0,
          'my_token' => 'T-'.$hotel->slug,
        ], $extra), ['X-Hotel' => $hotel->slug]);
    }

    public function test_a_reservation_belongs_to_the_hotel_of_the_request()
    {
        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->alpha, '0500000001');

        $response = $this->request($this->alpha, $room, $client);

        $response->assertJsonPath('result', 'success');
        $booking = Booking::forHotel($this->alpha->id)->first();
        $this->assertNotNull($booking);
        $this->assertSame($client->id, (int) $booking->ClientId);
        $this->assertSame(0, Booking::forHotel($this->beta->id)->count());
    }

    public function test_a_room_of_another_hotel_can_not_be_reserved()
    {
        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->beta, '0500000001');

        $response = $this->request($this->beta, $room, $client);

        $response->assertJsonPath('result', 'failed');
        $this->assertSame(0, Booking::forHotel($this->alpha->id)->count());
        $this->assertSame(0, Booking::forHotel($this->beta->id)->count());
    }

    public function test_a_client_of_another_hotel_can_not_be_used()
    {
        $room = $this->makeRoom($this->beta, 101);
        $foreignClient = $this->makeClient($this->alpha, '0500000001');

        $response = $this->request($this->beta, $room, $foreignClient);

        $response->assertJsonPath('result', 'failed');
        $this->assertSame(0, Booking::forHotel($this->beta->id)->count());
    }

    public function test_two_hotels_can_reserve_the_same_room_number()
    {
        $client = $this->makeClient($this->alpha, '0500000001');
        $clientB = $this->makeClient($this->beta, '0500000002');
        $roomA = $this->makeRoom($this->alpha, 101);
        $roomB = $this->makeRoom($this->beta, 101);

        $this->request($this->alpha, $roomA, $client)->assertJsonPath('result', 'success');
        $this->request($this->beta, $roomB, $clientB)->assertJsonPath('result', 'success');

        $this->assertSame(1, Booking::forHotel($this->alpha->id)->count());
        $this->assertSame(1, Booking::forHotel($this->beta->id)->count());
    }

    public function test_the_firebase_path_of_the_hotel_is_used()
    {
        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->alpha, '0500000001');

        $this->request($this->alpha, $room, $client)->assertJsonPath('result', 'success');

        Http::assertSent(function ($request) {
          return strpos($request->url(), '/fb-alpha/') !== false;
        });
        Http::assertNotSent(function ($request) {
          return strpos($request->url(), '/fb-beta/') !== false;
        });
    }

    public function test_the_guest_gets_the_password_by_the_sms_account_of_the_hotel()
    {
        config(['services.sms.token' => 'GLOBAL-SMS-TOKEN', 'services.authentica.key' => 'GLOBAL-AUTH-KEY']);
        $integration = new HotelIntegration(['sms_token' => 'ALPHA-TOKEN', 'sms_sender' => 'ALPHA', 'sms_url' => 'https://alpha-sms.example.test/send']);
        $integration->hotel_id = $this->alpha->id;
        $integration->save();
        DB::table('projectsvariables')->update(['GuestApp' => 1]);

        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->alpha, '0500000001');

        $this->request($this->alpha, $room, $client, ['guest_control' => 1, 'mobile' => '0500000001'])
             ->assertJsonPath('result', 'success');

        Http::assertSent(function ($request) {
          return $request->url() === 'https://alpha-sms.example.test/send'
              && $request->hasHeader('Authorization', 'Bearer ALPHA-TOKEN')
              && $request['sender'] === 'ALPHA'
              && preg_match('/^Welcome to Hotel alpha your password is \d{6}$/', $request['body']) === 1;
        });
        // the one time code goes out with the key of the installation, alpha has none of its own
        Http::assertSent(fn ($request) => $request->hasHeader('X-Authorization', 'GLOBAL-AUTH-KEY'));
    }

    private function reservedBooking($hotel): Booking
    {
        $room = $this->makeRoom($hotel, 101);
        $client = $this->makeClient($hotel, '0500000001');
        $this->request($hotel, $room, $client, ['mobile' => '0500000001'])->assertJsonPath('result', 'success');
        return Booking::forHotel($hotel->id)->first();
    }

    public function test_reception_can_send_the_guest_a_new_password()
    {
        config(['services.sms.token' => 'GLOBAL-SMS-TOKEN']);
        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $booking = $this->reservedBooking($this->alpha);
        $oldHash = $booking->getAttributes()['password'];

        $response = $this->postJson('/api/reservations/sendClientMessage', ['reservation' => $booking->id, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha']);

        $response->assertJsonPath('result', 'success');
        $newHash = Booking::forHotel($this->alpha->id)->find($booking->id)->getAttributes()['password'];
        $this->assertNotSame($oldHash, $newHash);
        $this->assertSame(0, strpos($newHash, '$2y$'));
        // the code in the SMS is the new password of the reservation, not just any number
        $checked = false;
        Http::assertSent(function ($request) use ($newHash, &$checked) {
          if (!isset($request['recipients']) || preg_match('/your password is (\d{6})$/', $request['body'], $m) !== 1) {
            return false;
          }
          $checked = password_verify($m[1], $newHash);
          return $checked && $request['recipients'] === ['966500000001'];
        });
        $this->assertTrue($checked);
    }

    public function test_only_staff_of_the_hotel_can_send_a_new_password()
    {
        DB::table('projectsvariables')->update(['GuestApp' => 1]);
        $booking = $this->reservedBooking($this->alpha);

        $this->postJson('/api/reservations/sendClientMessage', ['reservation' => $booking->id], ['X-Hotel' => 'alpha'])
             ->assertStatus(401)->assertJsonPath('result', 'failed');
        $this->postJson('/api/reservations/sendClientMessage', ['reservation' => $booking->id, 'my_token' => 'wrong'], ['X-Hotel' => 'alpha'])
             ->assertStatus(401)->assertJsonPath('error', 'a valid token is required');
        // the token of the hotel alpha is no good in the hotel beta
        $this->postJson('/api/reservations/sendClientMessage', ['reservation' => $booking->id, 'my_token' => 'T-alpha'], ['X-Hotel' => 'beta'])
             ->assertStatus(401);
    }

    public function test_a_reservation_that_does_not_exist_is_refused_without_a_crash()
    {
        $this->postJson('/api/reservations/sendClientMessage', ['reservation' => 99999, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha'])
             ->assertOk()
             ->assertJsonPath('result', 'failed');
    }
}
