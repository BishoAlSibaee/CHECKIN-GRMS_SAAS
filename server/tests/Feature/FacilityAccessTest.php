<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Facilityuser;
use App\Models\Restaurantorder;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The staff of a restaurant, coffee shop... log in with their facility and work on that facility only.
 */
class FacilityAccessTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $restaurant;
    private $coffee;
    private $room;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.facility' => 'enforce', 'tokens.modes.room' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeHotel('beta');
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
        $this->restaurant = $this->facility('Restaurant');
        $this->coffee = $this->facility('Coffee');
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->user($this->restaurant, 'chef', 'secret1');
        $this->user($this->coffee, 'chef', 'secret2');   // the same name in another facility
    }

    private function facility(string $name): Facility
    {
        return Tenant::runAs($this->hotel, function () use ($name) {
          $facility = new Facility();
          $type = new \App\Models\Facilitytype();
          $type->Name = $name;
          $type->save();
          $facility->TypeId = $type->id;
          $facility->TypeName = $name;
          $facility->Name = $name;
          $facility->Control = 0;
          $facility->photo = '';
          $facility->save();
          return $facility;
        });
    }

    private function user(Facility $facility, string $name, string $password): Facilityuser
    {
        return Tenant::runAs($this->hotel, function () use ($facility, $name, $password) {
          $user = new Facilityuser();
          $user->facility_id = $facility->id;
          $user->UserName = $name;
          $user->Password = $password;
          $user->Name = $name;
          $user->Mobile = '0';
          $user->token = '';
          $user->save();
          return $user;
        });
    }

    private function order(Facility $facility, int $status = 0): Restaurantorder
    {
        return Tenant::runAs($this->hotel, function () use ($facility, $status) {
          $order = new Restaurantorder();
          $order->Facility = $facility->id;
          $order->Reservation = 1;
          $order->room = 101;
          $order->RorS = 1;
          $order->roomId = $this->room->id;
          $order->dateTime = 1;
          $order->total = 10;
          $order->status = $status;
          $order->save();
          return $order;
        });
    }

    private function send(string $route, array $data = [], string $token = null)
    {
        return $this->postJson('/api/facilitys/'.$route, $data + ($token ? ['my_token' => $token] : []), ['X-Hotel' => 'alpha']);
    }

    private function loginAs(Facility $facility, string $password): string
    {
        return $this->send('loginFacilityUser', ['facility_id' => $facility->id, 'user' => 'chef', 'password' => $password])->assertOk()->json('my_token');
    }

    public function test_a_user_logs_in_to_his_own_facility_only()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');
        $barista = $this->loginAs($this->coffee, 'secret2');
        $this->assertNotSame($chef, $barista);

        // the same name with the password of the other facility is not a login
        $this->send('loginFacilityUser', ['facility_id' => $this->restaurant->id, 'user' => 'chef', 'password' => 'secret2'])->assertJsonPath('result', 'failed');
        $this->send('loginFacilityUser', ['facility_id' => $this->coffee->id, 'user' => 'chef', 'password' => 'secret1'])->assertJsonPath('result', 'failed');
        $this->send('loginFacilityUser', ['facility_id' => $this->restaurant->id, 'user' => 'chef', 'password' => 'nope'])->assertJsonPath('result', 'failed');
    }

    public function test_the_orders_of_a_facility_are_for_its_own_users_and_the_reception()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');
        $mine = $this->order($this->restaurant);
        $theirs = $this->order($this->coffee);

        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id])->assertStatus(401);
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], 'guess')->assertStatus(401);
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertOk()->assertJsonPath('result', 'success');
        $this->send('getRestOrders', ['facility_id' => $this->coffee->id], $chef)->assertStatus(403);
        $this->send('getRestOrder', ['facility_id' => $this->coffee->id, 'room_number' => 101], $chef)->assertStatus(403);

        $this->send('getRestOrderItems', ['order_id' => $mine->id], $chef)->assertOk();
        $this->send('getRestOrderItems', ['order_id' => $theirs->id], $chef)->assertStatus(403);

        $this->send('finishRestOrder', ['order_id' => $theirs->id], $chef)->assertStatus(403);
        $this->assertSame(0, (int) DB::table('restaurantorders')->where('id', $theirs->id)->value('status'));
        $this->send('finishRestOrder', ['order_id' => $mine->id], $chef)->assertJsonPath('result', 'success');
        $this->assertSame(1, (int) DB::table('restaurantorders')->where('id', $mine->id)->value('status'));

        // reception sees every facility, the other departments do not
        $this->send('getRestOrders', ['facility_id' => $this->coffee->id], 'RECEPTION')->assertOk();
        $this->send('finishRestOrder', ['order_id' => $theirs->id], 'RECEPTION')->assertJsonPath('result', 'success');
        $this->send('getRestOrders', ['facility_id' => $this->coffee->id], 'CLEANER')->assertStatus(403);
    }

    public function test_a_facility_user_sets_only_his_own_push_token()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');
        $this->send('setFacilityUserToken', ['token' => 'fcm-1'], $chef)->assertJsonPath('result', 'success');
        // naming another user does nothing to him
        $this->send('setFacilityUserToken', ['token' => 'fcm-2', 'facility_id' => $this->restaurant->id, 'user' => 'chef'], $chef)->assertJsonPath('result', 'success');
        $this->send('setFacilityUserToken', ['token' => 'fcm-3'])->assertStatus(401);

        $this->assertSame('fcm-2', DB::table('facilityusers')->where('facility_id', $this->restaurant->id)->value('token'));
        $this->assertSame('', DB::table('facilityusers')->where('facility_id', $this->coffee->id)->value('token'));
    }

    public function test_a_facility_token_is_not_a_staff_token_and_the_other_way()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');

        $this->getJson('/api/reservations/getServiceUsers?my_token='.$chef, ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->send('addParking', ['building_id' => 1, 'number' => 1, 'capacity' => 1], $chef)->assertStatus(401);
        $this->send('setFacilityUserToken', ['token' => 'x'], 'RECEPTION')->assertStatus(401);
        // the token of a hotel is no good in another
        $this->postJson('/api/facilitys/getRestOrders', ['facility_id' => $this->restaurant->id, 'my_token' => $chef], ['X-Hotel' => 'beta'])->assertStatus(401);
    }

    public function test_the_menus_and_orders_of_the_rooms_are_for_a_room_a_guest_or_a_facility_user()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');
        $roomToken = app(TokenService::class)->issueRoomToken($this->room)['token'];
        $data = ['facility_id' => $this->restaurant->id];

        foreach (['getRestaurantMenuesForRoom', 'getCoffeeShopMenuesForRoom', 'getLaundryItemsRoomDevice'] as $route) {
          $this->send($route, $data)->assertStatus(401);
          $this->send($route, $data, 'RECEPTION')->assertStatus(401);
          $this->send($route, $data, $roomToken)->assertOk();
          $this->send($route, $data, $chef)->assertOk();
        }
        $this->send('getRestaurantMenueMealsForRoom', $data + ['menue_id' => 1], $roomToken)->assertOk();

        // an order is placed for the room of the token
        $order = $data + ['total' => 5, 'countItems' => 0];
        $this->send('addRestaurantOrder', $order + ['room_id' => $this->room->id])->assertStatus(401);
        $other = $this->makeRoom($this->hotel, 102);
        $this->send('addRestaurantOrder', $order + ['room_id' => $other->id], $roomToken)->assertStatus(403);
        $this->assertNotContains($this->send('addRestaurantOrder', $order + ['room_id' => $this->room->id], $roomToken)->status(), [401, 403]);
        // the facility user is for his facility
        $this->send('addRestaurantOrder', ['facility_id' => $this->coffee->id, 'room_id' => $this->room->id, 'total' => 5, 'countItems' => 0], $chef)->assertStatus(403);
    }

    public function test_the_facility_and_type_lists_stay_open_for_the_login_screen_and_parkings_need_a_token()
    {
        $this->getJson('/api/facilitys/getfacilitys', ['X-Hotel' => 'alpha'])->assertOk();
        $this->getJson('/api/facilitys/getfacilitytypes', ['X-Hotel' => 'alpha'])->assertOk();

        $this->getJson('/api/facilitys/getParkings', ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->getJson('/api/facilitys/getParkings?my_token=RECEPTION', ['X-Hotel' => 'alpha'])->assertOk();
        $this->send('addParking', ['building_id' => 1, 'number' => 1, 'capacity' => 1], 'CLEANER')->assertStatus(403);
    }

    public function test_the_token_of_a_facility_user_ends_with_a_new_password_and_is_renewed_while_used()
    {
        $chef = $this->loginAs($this->restaurant, 'secret1');
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertOk();

        $this->travel(config('tokens.staff_hours') - 1)->hours();
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertOk();   // used: renewed
        $this->travel(config('tokens.staff_hours') - 1)->hours();
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertOk();
        $this->travel(config('tokens.staff_hours') + 1)->hours();
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertStatus(401);

        $chef = $this->loginAs($this->restaurant, 'secret1');
        $this->send('changeFacilityUserPassword', ['facility_id' => $this->restaurant->id, 'user' => 'chef', 'old_password' => 'secret1', 'new_password' => 'newsecret', 'conf_password' => 'newsecret'])->assertJsonPath('result', 'success');
        $this->send('getRestOrders', ['facility_id' => $this->restaurant->id], $chef)->assertStatus(401);
    }
}
