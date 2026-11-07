<?php

namespace Tests\Feature;

use App\Models\Floor;
use App\Models\Restaurantorder;
use App\Models\Serviceorder;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The orders of the rooms of a building, of a floor or of the whole hotel in one request (the reception searches).
 */
class OrdersOfManyRoomsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;
    private $b1;
    private $b2;
    private $f1;
    private $f2;
    private $f3;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
        $this->makeStaff($this->alpha, 'A-STAFF', 1001, 'Reception');
        $this->makeStaff($this->beta, 'B-STAFF', 1001, 'Reception');

        // building 1: floors 1 and 2 (rooms 101, 102 / 201); building 2: floor 3 (room 301)
        $this->b1 = $this->makeBuilding($this->alpha, 1, 'One');
        $this->b2 = $this->makeBuilding($this->alpha, 2, 'Two');
        $this->f1 = $this->floor($this->b1, 1);
        $this->f2 = $this->floor($this->b1, 2);
        $this->f3 = $this->floor($this->b2, 3);
        $this->room(101, $this->b1, $this->f1);
        $this->room(102, $this->b1, $this->f1);
        $this->room(201, $this->b1, $this->f2);
        $this->room(301, $this->b2, $this->f3);
    }

    private function floor($building, int $number)
    {
        return Tenant::runAs($this->alpha, function () use ($building, $number) {
          $floor = new Floor();
          $floor->building_id = $building->id;
          $floor->floorNumber = $number;
          $floor->rooms = 0;
          $floor->save();
          return $floor;
        });
    }

    private function room(int $number, $building, $floor)
    {
        $room = $this->makeRoom($this->alpha, $number);
        DB::table('rooms')->where('id', $room->id)->update(['building_id' => $building->id, 'floor_id' => $floor->id]);
        return $room;
    }

    private function serviceOrder($hotel, int $room, int $time, int $status = 0, string $dep = 'Cleanup')
    {
        Tenant::runAs($hotel, function () use ($room, $time, $status, $dep) {
          $o = new Serviceorder();
          $o->roomNumber = $room; $o->Reservation = 1; $o->RorS = 1; $o->dep = $dep; $o->dateTime = $time; $o->orderText = '';
          $o->status = $status; $o->responseDateTime = 0; $o->responseEmployee = 0;
          $o->save();
        });
    }

    private function restaurantOrder($hotel, int $room, int $time, int $status = 0)
    {
        Tenant::runAs($hotel, function () use ($room, $time, $status) {
          $o = new Restaurantorder();
          $o->Facility = 1; $o->Reservation = 1; $o->room = $room; $o->RorS = 1; $o->roomId = 1; $o->dateTime = $time; $o->total = 10; $o->status = $status;
          $o->save();
        });
    }

    private function search(string $route, array $data, string $token = 'A-STAFF', string $hotel = 'alpha')
    {
        return $this->postJson('/api/reservations/'.$route, $data + ['start_date' => 1000, 'end_date' => 2000, 'status' => 0, 'my_token' => $token], ['X-Hotel' => $hotel]);
    }

    private function rooms($response): array
    {
        $orders = $response->json('orders');
        $rooms = $orders ? array_column($orders, $response->json('orders.0.roomNumber') !== null ? 'roomNumber' : 'room') : [];
        sort($rooms);
        return $rooms;
    }

    public function test_the_orders_of_a_building_a_floor_and_the_whole_hotel()
    {
        foreach ([101, 102, 201, 301] as $i => $room) {
          $this->serviceOrder($this->alpha, $room, 1500);
          $this->restaurantOrder($this->alpha, $room, 1500);
        }

        $b1 = $this->search('getServiceOrdersByBuilding', ['building_id' => $this->b1->id])->assertOk();
        $this->assertSame('success', $b1->json('result'));
        $this->assertSame([101, 102, 201], $this->rooms($b1));
        $this->assertSame([301], $this->rooms($this->search('getServiceOrdersByBuilding', ['building_id' => $this->b2->id])));
        $this->assertSame([101, 102], $this->rooms($this->search('getServiceOrdersByFloor', ['floor_id' => $this->f1->id])));
        $this->assertSame([201], $this->rooms($this->search('getServiceOrdersByFloor', ['floor_id' => $this->f2->id])));
        $this->assertSame([101, 102, 201, 301], $this->rooms($this->search('getServiceOrdersByAll', [])));

        $this->assertSame([101, 102, 201], $this->rooms($this->search('getFacilityOrdersByBuilding', ['building_id' => $this->b1->id])));
        $this->assertSame([301], $this->rooms($this->search('getFacilityOrdersByFloor', ['floor_id' => $this->f3->id])));
        $this->assertSame([101, 102, 201, 301], $this->rooms($this->search('getFacilityOrdersByAll', [])));
    }

    public function test_the_status_and_the_dates_limit_the_orders()
    {
        $this->serviceOrder($this->alpha, 101, 1500, 0);
        $this->serviceOrder($this->alpha, 102, 1500, 1);
        $this->serviceOrder($this->alpha, 201, 5000, 0);   // out of the dates

        $this->assertSame([101], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 0])));
        $this->assertSame([102], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 1])));
        $this->assertSame([101, 201], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 0, 'end_date' => 9000])));
    }

    public function test_status_two_means_both_and_the_search_can_be_narrowed_to_a_room_a_floor_a_building_and_a_kind_of_order()
    {
        $this->serviceOrder($this->alpha, 101, 1500, 0, 'Cleanup');
        $this->serviceOrder($this->alpha, 101, 1600, 1, 'Laundry');
        $this->serviceOrder($this->alpha, 102, 1500, 0, 'Laundry');
        $this->serviceOrder($this->alpha, 301, 1500, 1, 'Cleanup');
        $room101 = DB::table('rooms')->where('RoomNumber', 101)->value('id');

        $this->assertSame([101, 101, 102, 301], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 2])));
        $this->assertSame([101, 101], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 2, 'room_id' => $room101])));
        $this->assertSame([101, 101, 102], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 2, 'floor_id' => $this->f1->id])));
        $this->assertSame([301], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 2, 'building_id' => $this->b2->id])));
        $this->assertSame([101, 301], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 2, 'order_type' => 'Cleanup'])));
        $this->assertSame([101], $this->rooms($this->search('getServiceOrdersByAll', ['status' => 0, 'floor_id' => $this->f1->id, 'order_type' => 'Cleanup'])));
        // narrowed together: the floor of building 1 and the building 2 have no room in common
        $this->assertEmpty($this->search('getServiceOrdersByAll', ['status' => 2, 'building_id' => $this->b2->id, 'floor_id' => $this->f1->id])->json('orders'));
    }

    public function test_no_orders_is_a_success_with_nothing_in_it_like_the_search_by_room()
    {
        $answer = $this->search('getServiceOrdersByBuilding', ['building_id' => $this->b1->id])->assertOk();

        $this->assertSame('success', $answer->json('result'));
        $this->assertEmpty($answer->json('orders'));
    }

    public function test_bad_requests_are_refused_with_a_reason()
    {
        $this->search('getServiceOrdersByBuilding', [])->assertJsonPath('result', 'failed');
        $this->search('getServiceOrdersByBuilding', ['building_id' => 99999])->assertJsonPath('result', 'failed');
        $this->search('getServiceOrdersByFloor', ['floor_id' => 99999])->assertJsonPath('result', 'failed');
        $this->search('getServiceOrdersByAll', ['start_date' => 3000, 'end_date' => 2000])->assertJsonPath('result', 'failed');
        $this->search('getServiceOrdersByAll', ['status' => 7])->assertJsonPath('result', 'failed');
        $this->search('getServiceOrdersByAll', ['room_id' => 99999])->assertJsonPath('result', 'failed');
        $this->postJson('/api/reservations/getServiceOrdersByAll', ['start_date' => 1, 'end_date' => 2, 'status' => 0], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }

    public function test_a_hotel_sees_its_own_orders_only()
    {
        $this->serviceOrder($this->alpha, 101, 1500);
        // the same room number in another hotel
        $this->serviceOrder($this->beta, 101, 1500);
        $this->restaurantOrder($this->beta, 101, 1500);

        $this->assertCount(1, $this->search('getServiceOrdersByAll', [])->json('orders'));
        $this->assertEmpty($this->search('getFacilityOrdersByAll', [])->json('orders'));
        // a building of another hotel is not found
        $this->search('getServiceOrdersByBuilding', ['building_id' => $this->b1->id], 'B-STAFF', 'beta')->assertJsonPath('result', 'failed');
    }
}
