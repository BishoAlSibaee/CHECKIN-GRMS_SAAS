<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The price of an order of a restaurant or a coffee shop is read from the menu by the server (the discount of an item is a percentage);
 * what the app sends as price or total is ignored.
 */
class OrderPricesTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;
    private $restaurant;
    private $coffee;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->room = $this->makeRoom($this->hotel, 101);
        $client = $this->makeClient($this->hotel, '0500000001');
        Tenant::runAs($this->hotel, function () use ($client) {
          $b = new Booking();
          foreach ([
            'RoomNumber' => 101, 'ClientId' => $client->id, 'Status' => 1, 'RoomOrSuite' => 1, 'MultiRooms' => 0, 'AddRoomNumber' => '0', 'AddRoomId' => '0',
            'StartDate' => now()->subDay()->toDateString(), 'Nights' => 3, 'EndDate' => now()->addDays(2)->toDateString(), 'BuildingNo' => 1, 'Floor' => 1,
            'ClientFirstName' => 'Ali', 'ClientLastName' => 'Omar', 'IdType' => 'ID', 'IdNumber' => '1', 'Email' => '', 'Rating' => 0,
            'MobileNumber' => '0500000001', 'password' => '',
          ] as $column => $value) {
            $b->$column = $value;
          }
          $b->save();
          DB::table('rooms')->where('id', $this->room->id)->update(['ReservationNumber' => $b->id, 'roomStatus' => 2]);
        });
        $this->restaurant = $this->facility('Restaurant');
        $this->coffee = $this->facility('CoffeeShop');
    }

    private function facility(string $type): Facility
    {
        return Tenant::runAs($this->hotel, function () use ($type) {
          $kind = new \App\Models\Facilitytype();
          $kind->Name = $type;
          $kind->save();
          $facility = new Facility();
          $facility->TypeId = $kind->id;
          $facility->TypeName = $type;
          $facility->Name = $type;
          $facility->Control = 0;
          $facility->photo = '';
          $facility->save();
          return $facility;
        });
    }

    // an item of the menu: the tables of the menus and their items are filled directly
    private function item(Facility $facility, string $name, float $price, float $discount): int
    {
        Schema::disableForeignKeyConstraints();
        $coffee = $facility->TypeName == 'CoffeeShop';
        $id = DB::table($coffee ? 'coffeeshopitems' : 'restaurantitems')->insertGetId($coffee
          ? ['Hotel' => $this->hotel->id, 'facility_id' => $facility->id, 'coffeeshopmenue_id' => 1, 'Menu' => 'm', 'Name' => $name, 'Desc' => 'd', 'Price' => $price, 'Discount' => $discount, 'photo' => '']
          : ['Hotel' => $this->hotel->id, 'facility_id' => $facility->id, 'restaurantmenue_id' => 1, 'menu' => 'm', 'name' => $name, 'desc' => 'd', 'price' => $price, 'descount' => $discount, 'photo' => '']);
        Schema::enableForeignKeyConstraints();
        return $id;
    }

    private function order(Facility $facility, array $lines)
    {
        $data = ['room_id' => $this->room->id, 'facility_id' => $facility->id, 'countItems' => count($lines), 'my_token' => 'RECEPTION'];
        foreach ($lines as $i => $line) {
          foreach ($line as $key => $value) {
            $data[$key.$i] = $value;
          }
        }
        return $this->postJson('/api/facilitys/addRestaurantOrder', $data, ['X-Hotel' => 'alpha']);
    }

    public function test_the_server_prices_the_order_from_the_menu_with_the_percentage_discount()
    {
        $burger = $this->item($this->restaurant, 'Burger', 40, 0);
        $pizza = $this->item($this->restaurant, 'Pizza', 50, 20);   // 20 % off: 40

        // the app says everything costs 1: ignored
        $answer = $this->order($this->restaurant, [
          ['itemNo' => $burger, 'quantity' => 2, 'price' => 1, 'total' => 2, 'name' => 'x', 'desc' => 'y'],
          ['itemNo' => $pizza, 'quantity' => 3, 'price' => 1, 'total' => 3, 'name' => 'x', 'desc' => 'y'],
        ])->assertJsonPath('result', 'success');

        $this->assertEquals(200, $answer->json('order.total'));   // 2 x 40 + 3 x 40
        $this->assertEquals([40.0, 40.0], DB::table('restaurantorderitems')->orderBy('id')->pluck('price')->map(function ($v) { return (float) $v; })->all());
        $this->assertEquals([80.0, 120.0], DB::table('restaurantorderitems')->orderBy('id')->pluck('total')->map(function ($v) { return (float) $v; })->all());
        $this->assertSame(['Burger', 'Pizza'], DB::table('restaurantorderitems')->orderBy('id')->pluck('name')->all());
    }

    public function test_a_coffee_shop_order_uses_the_items_of_the_coffee_shop()
    {
        $tea = $this->item($this->coffee, 'Tea', 10, 10);   // 9
        $answer = $answer = $this->order($this->coffee, [['itemNo' => $tea, 'quantity' => 4]])->assertJsonPath('result', 'success');
        $this->assertEquals(36, $answer->json('order.total'));
    }

    public function test_an_item_of_another_facility_or_a_bad_quantity_is_refused_and_nothing_is_saved()
    {
        $burger = $this->item($this->restaurant, 'Burger', 40, 0);
        $tea = $this->item($this->coffee, 'Tea', 10, 0);

        $this->order($this->restaurant, [['itemNo' => $tea, 'quantity' => 1]])->assertJsonPath('result', 'failed');
        $this->order($this->restaurant, [['itemNo' => 999, 'quantity' => 1]])->assertJsonPath('result', 'failed');
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 0]])->assertJsonPath('result', 'failed');
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => -2]])->assertJsonPath('result', 'failed');
        $this->order($this->restaurant, [['itemNo' => $burger, 'quantity' => 1], ['itemNo' => 999, 'quantity' => 1]])->assertJsonPath('result', 'failed');

        $this->assertSame(0, DB::table('restaurantorders')->count());
    }
}
