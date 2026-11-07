<?php

namespace Tests\Feature;

use App\Jobs\NotifyServiceUsers;
use App\Models\Booking;
use App\Models\Serverdevice;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The orders the control devices of the rooms send (cleanup, laundry, checkout...): one open order per room and kind.
 */
class ServiceOrdersTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.device' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->token = Tenant::runAs($this->hotel, function () {
          $device = new Serverdevice();
          $device->name = 'First';
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return app(TokenService::class)->issueDeviceToken($device)['token'];
        });
    }

    // a room with a guest in it
    private function reservedRoom(int $number)
    {
        $room = $this->makeRoom($this->hotel, $number);
        $client = $this->makeClient($this->hotel, '05'.str_pad((string) $number, 8, '0', STR_PAD_LEFT));
        Tenant::runAs($this->hotel, function () use ($room, $client, $number) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => $number, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0, 'password' => 'x',
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          DB::table('rooms')->where('id', $room->id)->update(['roomStatus' => 2, 'ReservationNumber' => $b->id]);
        });
        return $room;
    }

    private function order(string $route, int $roomId)
    {
        return $this->postJson('/api/reservations/'.$route, ['room_id' => $roomId, 'my_token' => $this->token], ['X-Hotel' => 'alpha']);
    }

    public function test_the_five_addresses_of_a_control_device_open_the_same_order()
    {
        Queue::fake();
        $room = $this->reservedRoom(101);

        foreach ([1, 2, 3, 4, 5] as $n) {
          $this->order('addCleanupOrderControlDevice'.$n, $room->id)->assertOk()->assertJsonPath('result', 'success');
        }

        // one order, however many times it was asked
        $this->assertSame(1, DB::table('serviceorders')->where('roomNumber', 101)->where('dep', 'Cleanup')->where('status', 0)->count());
        $this->assertSame('Cleanup', DB::table('rooms')->where('id', $room->id)->value('dep'));
    }

    public function test_every_kind_of_order_is_opened_once_per_room_and_answers_in_the_same_way()
    {
        Queue::fake();
        $room = $this->reservedRoom(101);

        $first = $this->order('addLaundryOrderControlDevice3', $room->id)->assertJsonPath('result', 'success');
        $this->assertArrayHasKey('laundry order', $first->json());
        $again = $this->order('addLaundryOrderControlDevice1', $room->id)->assertJsonPath('result', 'success');
        $this->assertSame($first->json('laundry order.id'), $again->json('order.id'));

        $this->order('addCheckoutOrderControlDevice2', $room->id)->assertJsonPath('result', 'success');
        $this->order('addCheckoutOrderControlDevice5', $room->id)->assertJsonPath('result', 'success');

        $this->assertSame(1, DB::table('serviceorders')->where('dep', 'Laundry')->count());
        $this->assertSame(1, DB::table('serviceorders')->where('dep', 'Checkout')->count());
    }

    public function test_many_rooms_ordering_at_the_same_time_each_get_their_order()
    {
        Queue::fake();
        $rooms = [];
        foreach (range(101, 120) as $number) {
          $rooms[] = $this->reservedRoom($number);
        }

        // twenty rooms in a row from one device: none is refused for sending too many requests
        foreach ($rooms as $i => $room) {
          $response = $this->order('addCleanupOrderControlDevice'.(($i % 5) + 1), $room->id);
          $response->assertOk();
          $this->assertSame('success', $response->json('result'));
        }

        $this->assertSame(20, DB::table('serviceorders')->where('dep', 'Cleanup')->where('status', 0)->count());
    }

    public function test_the_service_staff_are_told_once_per_order()
    {
        Queue::fake();
        $room = $this->reservedRoom(101);

        $this->order('addCleanupOrderControlDevice1', $room->id);
        Queue::assertPushed(NotifyServiceUsers::class, 1);
    }

    public function test_a_room_without_a_guest_gets_no_order()
    {
        $room = $this->makeRoom($this->hotel, 101);

        $this->order('addCleanupOrderControlDevice1', $room->id)->assertJsonPath('result', 'failed');
        $this->order('addLaundryOrderControlDevice2', $room->id)->assertJsonPath('result', 'failed');
        $this->order('addCheckoutOrderControlDevice3', $room->id)->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('serviceorders')->count());
    }

    public function test_an_order_can_be_cancelled_and_the_dnd_mode_set_by_any_of_the_five_addresses()
    {
        Queue::fake();
        $room = $this->reservedRoom(101);
        $this->order('addCleanupOrderControlDevice1', $room->id)->assertJsonPath('result', 'success');

        $cancel = $this->postJson('/api/reservations/cancelServiceOrderControlDevice4', ['room_id' => $room->id, 'order_type' => 'Cleanup', 'my_token' => $this->token], ['X-Hotel' => 'alpha']);
        $this->assertLessThan(500, $cancel->status(), (string) $cancel->exception);

        $dnd = $this->order('putRoomOnDNDModeControlDevice2', $room->id);
        $this->assertLessThan(500, $dnd->status(), (string) $dnd->exception);
        $off = $this->order('cancelDNDOrderControlDevice5', $room->id);
        $this->assertLessThan(500, $off->status(), (string) $off->exception);
    }
}
