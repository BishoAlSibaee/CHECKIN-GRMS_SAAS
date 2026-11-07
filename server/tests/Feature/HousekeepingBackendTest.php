<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Facilityuser;
use App\Jobs\NotifyServiceUsers;
use App\Jobs\SendPush;
use App\Services\GoogleServiceAccount;
use Illuminate\Support\Facades\Queue;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * What the housekeeping app needs from the server: an employee works on his own record only, a user of a facility gets a Firebase token that reads the rooms.
 */
class HousekeepingBackendTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $cleaner;
    private $other;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.staff' => 'enforce', 'tokens.modes.facility' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->cleaner = $this->makeStaff($this->hotel, 'CLEANER', 1002, 'Cleanup');
        $this->other = $this->makeStaff($this->hotel, 'OTHER', 1003, 'Cleanup');
    }

    private function send(string $path, array $data, string $token)
    {
        return $this->postJson('/api/'.$path, $data, ['X-Hotel' => 'alpha', 'Authorization' => 'Bearer '.$token]);
    }

    public function test_an_employee_changes_his_own_push_token_but_not_the_one_of_another()
    {
        $this->send('users/modifyUserFirebaseToken', ['id' => $this->cleaner->id, 'token' => 'fcm-1'], 'CLEANER')->assertOk()->assertJson(['result' => 'success']);
        $this->send('users/modifyUserFirebaseToken', ['id' => $this->other->id, 'token' => 'fcm-2'], 'CLEANER')->assertStatus(403);
        $this->send('users/modifyUserFirebaseToken', ['id' => $this->other->id, 'token' => 'fcm-3'], 'RECEPTION')->assertOk()->assertJson(['result' => 'success']);
        $this->assertSame('fcm-3', Tenant::runAs($this->hotel, function () { return \App\Models\Serviceemployee::find($this->other->id)->token; }));
    }

    public function test_the_push_token_goes_to_the_staff_list_the_pushes_read_and_a_logged_out_phone_is_not_pushed()
    {
        $this->send('users/modifyUserFirebaseToken', ['id' => $this->cleaner->id, 'token' => 'fcm-phone'], 'CLEANER')->assertOk();
        // the app can not write the ServiceUsers node any more: the server writes the token there
        Http::assertSent(function ($request) {
          return $request->method() === 'PATCH' && strpos($request->url(), '/ServiceUsers/1002.json') !== false && $request['token'] === 'fcm-phone';
        });

        // a phone that logged out has the token 0: nobody is pushed
        $staff = ['1002' => ['name' => 'Maid', 'jobNumber' => 1002, 'department' => 'Cleanup', 'mobile' => 1, 'token' => '0', 'control' => 'all', 'logedin' => 0]];
        Http::fake(['*' => Http::response($staff, 200)]);
        Queue::fake();
        $room = $this->makeRoom($this->hotel, 101);
        Tenant::runAs($this->hotel, function () use ($room) {
          (new NotifyServiceUsers('Cleanup', $room->id))->handle();
        });
        Queue::assertNotPushed(SendPush::class);
    }

    public function test_a_new_restaurant_order_sets_the_flags_of_the_room_and_pushes_the_users_of_the_facility()
    {
        $room = $this->makeRoom($this->hotel, 101);
        Http::fake();
        Queue::fake();
        Tenant::runAs($this->hotel, function () use ($room) {
          $type = new \App\Models\Facilitytype();
          $type->Name = 'Restaurant';
          $type->save();
          $facility = new Facility();
          $facility->TypeId = $type->id;
          $facility->TypeName = 'Restaurant';
          $facility->Name = 'Grill';
          $facility->Control = 0;
          $facility->photo = '';
          $facility->save();
          foreach (['chef' => 'fcm-chef', 'cook' => '0', 'helper' => ''] as $name => $token) {
            $user = new Facilityuser();
            $user->facility_id = $facility->id;
            $user->UserName = $name;
            $user->Password = 'secret1';
            $user->Name = $name;
            $user->Mobile = '0';
            $user->token = $token;
            $user->save();
          }
          $order = new \App\Models\Restaurantorder();
          $order->dateTime = 1792919838799;
          app(\App\Http\Controllers\FacilityOrders::class)->announceRestaurantOrder($room, $facility, $order);
        });
        // the flags the app of the restaurant listens to
        Http::assertSent(function ($request) {
          return $request->method() === 'PATCH' && strpos($request->url(), '/Rooms/B') !== false && $request['Restaurant'] === 1792919838799 && $request['Facility'] > 0;
        });
        // only the user with a phone is pushed (a token 0 or empty is a logged out phone)
        Queue::assertPushed(SendPush::class, 1);
        Queue::assertPushed(SendPush::class, function ($job) {
          return $job->token === 'fcm-chef' && $job->notification['title'] === '101 Grill';
        });
    }

    public function test_an_employee_reads_his_own_rooms_only()
    {
        $this->makeRoom($this->hotel, 101);
        $this->send('users/getUserRooms', ['id' => $this->cleaner->id], 'CLEANER')->assertOk()->assertJsonCount(1);
        $this->send('users/getUserRooms', ['id' => $this->other->id], 'CLEANER')->assertStatus(403);
        $this->send('users/getUserRooms', ['id' => $this->other->id], 'RECEPTION')->assertOk();
    }

    public function test_a_user_of_a_facility_gets_a_token_that_only_reads_the_rooms()
    {
        $this->mock(GoogleServiceAccount::class, function ($mock) {
          $mock->shouldReceive('customToken')->once()->andReturnUsing(function ($uid, $claims) {
            return json_encode(['uid' => $uid, 'claims' => $claims]);
          });
        });
        $user = Tenant::runAs($this->hotel, function () {
          $type = new \App\Models\Facilitytype();
          $type->Name = 'Restaurant';
          $type->save();
          $facility = new Facility();
          $facility->TypeId = $type->id;
          $facility->TypeName = 'Restaurant';
          $facility->Name = 'Restaurant';
          $facility->Control = 0;
          $facility->photo = '';
          $facility->save();
          $user = new Facilityuser();
          $user->facility_id = $facility->id;
          $user->UserName = 'chef';
          $user->Password = 'secret1';
          $user->Name = 'chef';
          $user->Mobile = '0';
          $user->token = '';
          $user->save();
          return $user;
        });
        $login = $this->postJson('/api/facilitys/loginFacilityUser', ['facility_id' => $user->facility_id, 'user' => 'chef', 'password' => 'secret1'], ['X-Hotel' => 'alpha'])->json('my_token');
        $answer = $this->send('facilitys/firebaseToken', [], $login)->assertOk();
        $this->assertSame('success', $answer->json('result'));
        $decoded = json_decode($answer->json('token'), true);
        $this->assertSame(['kind' => 'staff', 'hotel' => $this->hotel->firebase_prefix, 'dept' => 'Facility'], $decoded['claims']);
        // the restaurant app lists the rooms to show the orders of each room
        $this->getJson('/api/roomsManagement/getRooms', ['X-Hotel' => 'alpha', 'Authorization' => 'Bearer '.$login])->assertOk();
        $this->getJson('/api/roomsManagement/getRooms', ['X-Hotel' => 'alpha'])->assertStatus(401);
        // no token, no answer; a staff token is not a facility token
        $this->postJson('/api/facilitys/firebaseToken', [], ['X-Hotel' => 'alpha'])->assertStatus(401);
        $this->send('facilitys/firebaseToken', [], 'CLEANER')->assertStatus(401);
    }
}
