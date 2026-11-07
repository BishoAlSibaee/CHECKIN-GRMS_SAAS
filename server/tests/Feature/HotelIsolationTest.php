<?php

namespace Tests\Feature;

use App\Http\Controllers\Reservations;
use App\Services\TokenService;
use App\Models\Client;
use App\Models\Facility;
use App\Models\Facilityuser;
use App\Models\Room;
use App\Support\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

class HotelIsolationTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
    }

    public function test_a_hotel_only_sees_its_own_rows()
    {
        $this->makeBuilding($this->alpha, 1, 'Alpha tower');
        $this->makeBuilding($this->beta, 1, 'Beta tower');
        $this->makeStaff($this->alpha, 'T-alpha');
        $this->makeStaff($this->beta, 'T-beta');

        $this->getJson('/api/roomsManagement/getbuildings?my_token=T-alpha', ['X-Hotel' => 'alpha'])
             ->assertJsonCount(1)
             ->assertJsonPath('0.buildingName', 'Alpha tower');
        $this->getJson('/api/roomsManagement/getbuildings?my_token=T-beta', ['X-Hotel' => 'beta'])
             ->assertJsonCount(1)
             ->assertJsonPath('0.buildingName', 'Beta tower');
    }

    public function test_two_hotels_can_use_the_same_room_number()
    {
        $this->makeRoom($this->alpha, 101);
        $this->makeRoom($this->beta, 101);

        $this->assertSame(1, Room::forHotel($this->alpha->id)->count());
        $this->assertSame(1, Room::forHotel($this->beta->id)->count());
    }

    public function test_one_hotel_can_not_use_a_room_number_twice()
    {
        $this->makeRoom($this->alpha, 101);

        $this->expectException(QueryException::class);
        $this->makeRoom($this->alpha, 101);
    }

    public function test_new_rows_always_belong_to_the_active_hotel()
    {
        $client = Tenant::runAs($this->alpha, function () {
          $client = new Client();
          $client->Hotel = $this->beta->id; // trying to write into another hotel
          $client->FirstName = 'Test';
          $client->LastName = 'Guest';
          $client->Mobile = '0500000000';
          $client->IdType = 'ID';
          $client->IdNumber = '1';
          $client->save();
          return $client;
        });

        $this->assertSame($this->alpha->id, (int) DB::table('clients')->where('id', $client->id)->value('Hotel'));
    }

    public function test_a_row_of_another_hotel_can_not_be_found_or_changed()
    {
        $client = $this->makeClient($this->alpha, '0500000001');

        Tenant::runAs($this->beta, function () use ($client) {
          $this->assertNull(Client::find($client->id));
          $this->assertSame(0, Client::where('Mobile', '0500000001')->update(['FirstName' => 'Hacked']));
        });
        $this->assertSame('Test', Client::forHotel($this->alpha->id)->find($client->id)->FirstName);
    }

    public function test_the_same_mobile_can_be_used_in_two_hotels()
    {
        $this->makeClient($this->alpha, '0500000001');
        $this->makeClient($this->beta, '0500000001');

        $rules = ['mobile' => 'tenant_unique:clients,Mobile'];
        Tenant::runAs($this->alpha, function () use ($rules) {
          $this->assertTrue(Validator::make(['mobile' => '0500000002'], $rules)->passes());
          $this->assertTrue(Validator::make(['mobile' => '0500000001'], $rules)->fails());
        });
    }

    public function test_exists_rules_do_not_see_other_hotels()
    {
        $client = $this->makeClient($this->alpha, '0500000001');
        $rules = ['id' => 'tenant_exists:clients,id'];

        Tenant::runAs($this->alpha, function () use ($client, $rules) {
          $this->assertTrue(Validator::make(['id' => $client->id], $rules)->passes());
        });
        Tenant::runAs($this->beta, function () use ($client, $rules) {
          $this->assertTrue(Validator::make(['id' => $client->id], $rules)->fails());
        });
    }

    public function test_a_room_of_another_hotel_is_not_found_by_number()
    {
        $this->makeRoom($this->alpha, 777);
        $this->makeStaff($this->alpha, 'T-alpha');
        $this->makeStaff($this->beta, 'T-beta');

        // the room itself is returned when it exists
        $this->postJson('/api/roomsManagement/getRoomByNumber', ['room_number' => 777, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha'])
             ->assertJsonPath('RoomNumber', 777);
        $this->postJson('/api/roomsManagement/getRoomByNumber', ['room_number' => 777, 'my_token' => 'T-beta'], ['X-Hotel' => 'beta'])
             ->assertJsonPath('result', 'failed');
    }

    public function test_a_staff_token_only_works_in_its_own_hotel()
    {
        $this->makeStaff($this->alpha, 'ALPHA-TOKEN');

        Tenant::runAs($this->alpha, function () {
          $this->assertNotNull(app(TokenService::class)->staff('ALPHA-TOKEN'));
        });
        Tenant::runAs($this->beta, function () {
          $this->assertNull(app(TokenService::class)->staff('ALPHA-TOKEN'));
        });
    }

    public function test_the_same_job_number_can_exist_in_two_hotels()
    {
        $this->makeStaff($this->alpha, 'T-ALPHA', 2002);
        $this->makeStaff($this->beta, 'T-BETA', 2002);

        $this->assertSame(2, DB::table('serviceemployees')->where('jobNumber', 2002)->count());
    }

    public function test_a_facility_user_can_not_log_in_through_another_hotel()
    {
        DB::table('facilitytypes')->insert(['Name' => 'Spa', 'created_at' => now(), 'updated_at' => now()]);
        $typeId = DB::table('facilitytypes')->value('id');

        $facilityId = Tenant::runAs($this->alpha, function () use ($typeId) {
          $facility = new Facility();
          $facility->TypeId = $typeId;
          $facility->TypeName = 'Spa';
          $facility->Name = 'Alpha spa';
          $facility->Control = 0;
          $facility->photo = 'x';
          $facility->save();

          $user = new Facilityuser();
          $user->facility_id = $facility->id;
          $user->UserName = 'alphaspa';
          $user->Password = 'secret1';
          $user->Name = 'Alpha spa';
          $user->Mobile = '0';
          $user->token = '0';
          $user->save();
          return $facility->id;
        });

        $login = ['facility_id' => $facilityId, 'user' => 'alphaspa', 'password' => 'secret1'];
        $this->postJson('/api/facilitys/loginFacilityUser', $login, ['X-Hotel' => 'alpha'])
             ->assertJsonPath('result', 'success');
        $this->postJson('/api/facilitys/loginFacilityUser', $login, ['X-Hotel' => 'beta'])
             ->assertJsonPath('result', 'failed');
    }

    public function test_every_hotel_has_its_own_firebase_path()
    {
        $controller = new Reservations();

        Tenant::runAs($this->alpha, function () use ($controller) {
          $this->assertSame('fb-alpha', $controller->projectName);
        });
        Tenant::runAs($this->beta, function () use ($controller) {
          $this->assertSame('fb-beta', $controller->projectName);
        });
    }

    public function test_the_links_follow_the_hotel_domain()
    {
        $hotel = $this->makeHotel('gamma', ['domain' => 'gamma.example.test']);
        $controller = new Reservations();

        Tenant::runAs($hotel, function () use ($controller) {
          $this->assertSame('https://gamma.example.test/Guest', $controller->projectUrl);
          $this->assertSame('https://gamma.example.test/', $controller->URL);
        });
    }
}
