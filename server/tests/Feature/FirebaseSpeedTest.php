<?php

namespace Tests\Feature;

use App\Http\Controllers\HotelSettings;
use App\Http\Controllers\Reservations;
use App\Models\Booking;
use App\Models\Floor;
use App\Models\Room;
use App\Services\FirebaseDatabase;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use App\Jobs\RoomCheckin;
use App\Jobs\RoomMessage;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Every call to Firebase costs a round trip, so the number of calls is what makes the application slow.
 * These tests keep the number of calls small.
 */
class FirebaseSpeedTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['test-database.firebaseio.com/*' => Http::response(['ok' => true], 200)]);
        $this->alpha = $this->makeHotel('alpha');
        $this->alpha->createDefaultSettings();
        $this->makeStaff($this->alpha, 'T-alpha', 1001, 'Reception');
    }

    // the calls made to the database, in order
    private function calls(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0])->filter(fn (Request $r) => strpos($r->url(), 'test-database') !== false)->values()->all();
    }

    public function test_a_floor_of_rooms_is_written_to_firebase_with_one_call()
    {
        $building = $this->makeBuilding($this->alpha, 1);
        $floor = Tenant::runAs($this->alpha, function () use ($building) {
          $floor = new Floor();
          $floor->building_id = $building->id;
          $floor->floorNumber = 1;
          $floor->rooms = 0;
          $floor->save();
          return $floor;
        });

        $this->postJson('/api/roomsManagement/addfloorrooms', ['BuildingId' => $building->id, 'FloorId' => $floor->id, 'Rooms' => 4, 'start' => 101, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha'])
             ->assertJsonPath('result', 'success');

        $calls = $this->calls();
        $this->assertCount(1, $calls);
        $this->assertSame('PATCH', $calls[0]->method());
        $this->assertSame('https://test-database.firebaseio.com/.json', $calls[0]->url());
        $paths = array_keys($calls[0]->data());
        sort($paths);
        $this->assertSame(['fb-alpha/Rooms/B1/F1/R101', 'fb-alpha/Rooms/B1/F1/R102', 'fb-alpha/Rooms/B1/F1/R103', 'fb-alpha/Rooms/B1/F1/R104'], $paths);
        $room = $calls[0]->data()['fb-alpha/Rooms/B1/F1/R102'];
        $this->assertGreaterThan(50, count($room));
        $this->assertSame(102, $room['RoomNumber']);
        $this->assertSame(1, $room['roomStatus']);
        $this->assertSame(4, Room::forHotel($this->alpha->id)->count());
    }

    public function test_a_setting_of_the_whole_hotel_is_one_call_whatever_the_number_of_rooms()
    {
        foreach (range(101, 125) as $number) {
          $this->makeRoom($this->alpha, $number);
        }

        $results = Tenant::runAs($this->alpha, fn () => app(HotelSettings::class)->setWelcomeMessageInDBs('Welcome *G to us'));

        $this->assertSame(25, DB::table('rooms')->where('WelcomeMessage', 'Welcome *G to us')->count());
        $this->assertCount(25, $results);
        $calls = $this->calls();
        $this->assertCount(1, $calls);
        $this->assertCount(25, $calls[0]->data());
        $this->assertSame('Welcome *G to us', $calls[0]->data()['fb-alpha/Rooms/B1/F1/R110/WelcomeMessage']);
    }

    public function test_every_bulk_setting_changes_the_database_and_firebase_together()
    {
        $this->makeRoom($this->alpha, 101);
        $this->makeRoom($this->alpha, 102);
        $reservations = app(HotelSettings::class);

        Tenant::runAs($this->alpha, function () use ($reservations) {
          $reservations->setTemperature(23);
          $reservations->setTempIntervalInDBs(5);
          $reservations->setDoorInterval(7);
          $reservations->setCheckinModeDurationInDBs(2);
          $reservations->setCheckoutModeDurationInDBs(3);
          $reservations->setLogoInDBs('logo.png');
        });

        $this->assertSame(2, DB::table('rooms')->where(['TempSetPoint' => 23, 'SetPointInterval' => 5, 'DoorWarning' => 7, 'CheckInModeTime' => 2, 'CheckOutModeTime' => 3, 'Logo' => 'logo.png'])->count());
        $this->assertCount(6, $this->calls());
        $this->assertSame(23, $this->calls()[0]->data()['fb-alpha/Rooms/B1/F1/R102/TempSetPoint']);
        $this->assertSame('logo.png', $this->calls()[5]->data()['fb-alpha/Rooms/B1/F1/R101/Logo']);
    }

    public function test_a_reservation_makes_one_call_to_firebase_while_the_guest_waits()
    {
        // the pushes to the tablet are jobs for the queue worker, they are not part of the request
        Queue::fake();
        $room = $this->makeRoom($this->alpha, 101);
        $client = $this->makeClient($this->alpha, '0500000001');

        $this->postJson('/api/reservations/addRoomReservation', [
          'room_id' => $room->id, 'first_name' => 'Ali', 'last_name' => 'Omar', 'mobile' => '0500000001', 'id_type' => 'ID', 'id_number' => '123',
          'start_date' => date('Y-m-d'), 'nights' => 2, 'multi_rooms' => 0, 'add_rooms_ids' => 0, 'client_id' => $client->id, 'guest_control' => 0, 'my_token' => 'T-alpha',
        ], ['X-Hotel' => 'alpha'])->assertJsonPath('result', 'success');

        $urls = array_map(fn (Request $r) => $r->method().' '.str_replace('https://test-database.firebaseio.com/', '', $r->url()), $this->calls());
        $this->assertSame(['PATCH fb-alpha/Rooms/B1/F1/R101.json'], $urls);
        Queue::assertPushed(RoomMessage::class);
        Queue::assertPushed(RoomCheckin::class);
    }

    public function test_the_welcome_message_comes_from_the_database_with_the_name_of_the_guest()
    {
        $room = $this->makeRoom($this->alpha, 101);
        DB::table('rooms')->where('id', $room->id)->update(['WelcomeMessage' => 'Hello *G welcome']);
        $booking = new Booking();
        $booking->ClientFirstName = 'Ali';
        $booking->ClientLastName = 'Omar';

        $message = Tenant::runAs($this->alpha, fn () => app(Reservations::class)->getRoomMessage(Room::find($room->id), $booking));

        $this->assertSame('Hello Ali Omar welcome', $message);
        $this->assertCount(0, $this->calls());
    }

    public function test_the_token_of_a_room_is_asked_once_for_the_whole_request()
    {
        $room = $this->makeRoom($this->alpha, 101);
        $reservations = app(Reservations::class);

        Tenant::runAs($this->alpha, function () use ($reservations, $room) {
          $reservations->getRoomToken(Room::find($room->id));
          $reservations->getRoomToken(Room::find($room->id));
        });

        $this->assertCount(1, $this->calls());
    }

    public function test_many_places_are_updated_in_as_few_calls_as_possible()
    {
        $firebase = app(FirebaseDatabase::class);
        $values = [];
        foreach (range(1, 1000) as $i) {
          $values['hotel/B1/F1/R'.$i.'/TempSetPoint'] = 24;
        }

        $this->assertTrue($firebase->updateMany($values));
        $this->assertCount(3, $this->calls());      // 400 + 400 + 200
        $this->assertCount(400, $this->calls()[0]->data());
        $this->assertCount(200, $this->calls()[2]->data());

        $this->assertTrue($firebase->updateMany([]));
        $this->assertCount(3, $this->calls());      // nothing to send, nothing sent
    }

    public function test_a_refused_update_is_reported()
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['test-database.firebaseio.com/*' => Http::response(['error' => 'denied'], 401)]);

        $this->assertFalse(app(FirebaseDatabase::class)->updateMany(['a/b' => 1]));
    }

    public function test_the_calls_share_one_connection()
    {
        app(FirebaseDatabase::class)->get('https://test-database.firebaseio.com/a.json');

        $handler = (new \ReflectionClass(FirebaseDatabase::class))->getProperty('handler');
        $handler->setAccessible(true);
        $first = $handler->getValue();
        app(FirebaseDatabase::class)->get('https://test-database.firebaseio.com/b.json');

        $this->assertNotNull($first);
        $this->assertSame($first, $handler->getValue());
    }
}
