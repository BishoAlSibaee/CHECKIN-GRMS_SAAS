<?php

namespace Tests\Feature;

use App\Models\Elevator;
use App\Models\ElevatorFloor;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The elevators of a hotel: they are added, given the floors they stop at, read by the apps and deleted.
 */
class ElevatorsTest extends TestCase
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
        $this->makeStaff($this->alpha, 'A-RECEPTION', 1001, 'Reception');
        $this->makeStaff($this->alpha, 'A-CLEANER', 1002, 'Cleanup');
        $this->makeStaff($this->beta, 'B-RECEPTION', 1001, 'Reception');
        $this->makeBuilding($this->alpha, 1, 'Tower');
        $this->makeBuilding($this->beta, 1, 'Tower');
        foreach (['G', '1', '2', '3'] as $code) {
          DB::table('elevator_floors')->insert(['code' => $code]);
        }
    }

    private function send(string $verb, string $route, array $data = [], string $token = 'A-RECEPTION', string $hotel = 'alpha')
    {
        return $this->json($verb, '/api/elevator/'.$route, $data + ['my_token' => $token], ['X-Hotel' => $hotel]);
    }

    private function addElevator(int $number = 1, string $hotel = 'alpha', string $token = 'A-RECEPTION'): int
    {
        $response = $this->send('POST', 'addElevator', ['number' => $number, 'buildingName' => 'Tower', 'buildingNumber' => 1], $token, $hotel)->assertOk();
        $this->assertSame('success', $response->json('result'), json_encode($response->json()));
        return $response->json('elevator.id');
    }

    public function test_reception_adds_an_elevator_and_the_cleaner_can_not()
    {
        $this->send('POST', 'addElevator', ['number' => 1, 'buildingName' => 'Tower', 'buildingNumber' => 1], 'A-CLEANER')->assertStatus(403);
        $id = $this->addElevator(1);

        $this->assertSame(1, DB::table('elevators')->count());
        $this->assertSame($this->alpha->id, (int) DB::table('elevators')->where('id', $id)->value('hotel_id'));
        // the same number in the same building is refused
        $this->send('POST', 'addElevator', ['number' => 1, 'buildingName' => 'Tower', 'buildingNumber' => 1])->assertJsonPath('result', 'error');
    }

    public function test_an_elevator_gets_the_floors_it_stops_at_and_the_apps_read_them()
    {
        $id = $this->addElevator(1);
        $floors = ElevatorFloor::orderBy('id')->pluck('id')->all();

        $this->send('POST', 'addElevatorPermissions', ['elevator_id' => $id, 'permission_id' => [$floors[0], $floors[2]]])->assertJsonPath('result', 'success');

        $one = $this->send('POST', 'getElevatorPermissionByElevatorId', ['elevator_id' => $id], 'A-CLEANER')->assertOk();
        $this->assertSame('success', $one->json('result'));
        $this->assertCount(2, $one->json('permissions'));
        $this->assertCount(4, $one->json('elevatorFloors'));

        $forApp = $this->send('GET', 'getElevatorsForApp', [], 'A-CLEANER')->assertOk();
        $this->assertSame($id, $forApp->json('elevators.0.id'));
        $this->assertCount(2, $forApp->json('elevators.0.permissions'));

        $this->assertCount(1, $this->send('GET', 'getElevators', [], 'A-CLEANER')->assertOk()->json());
        $this->assertCount(4, $this->send('GET', 'getElevatorFloors', [], 'A-CLEANER')->assertOk()->json());

        // an empty list takes every floor away
        $this->send('POST', 'addElevatorPermissions', ['elevator_id' => $id])->assertJsonPath('result', 'success');
        $this->assertCount(0, $this->send('POST', 'getElevatorPermissionByElevatorId', ['elevator_id' => $id])->json('permissions'));
    }

    public function test_an_elevator_needs_a_building_of_the_hotel_and_its_floors_can_be_replaced()
    {
        $this->send('POST', 'addElevator', ['number' => 1, 'buildingName' => 'Nowhere', 'buildingNumber' => 9])->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('elevators')->count());

        $id = $this->addElevator(1);
        $floors = ElevatorFloor::orderBy('id')->pluck('id')->all();
        $this->send('POST', 'editElevatorPermissions', ['id_elevator' => $id, 'permission' => [$floors[0], $floors[1]]])->assertJsonPath('result', 'success');
        $this->assertSame(2, DB::table('elevator_permissions')->where('elevator_id', $id)->count());
        $this->send('POST', 'editElevatorPermissions', ['id_elevator' => $id, 'permission' => $floors[3].','.$floors[2]])->assertJsonPath('result', 'success');
        $this->assertEqualsCanonicalizing([$floors[2], $floors[3]], DB::table('elevator_permissions')->where('elevator_id', $id)->pluck('permission_id')->all());
        $this->send('POST', 'editElevatorPermissions', ['id_elevator' => $id, 'permission' => [$floors[0]]], 'A-CLEANER')->assertStatus(403);
    }

    public function test_an_elevator_is_renumbered_and_deleted_with_its_floors()
    {
        $id = $this->addElevator(1);
        $floor = ElevatorFloor::first()->id;
        $this->send('POST', 'addElevatorPermissions', ['elevator_id' => $id, 'permission_id' => [$floor]])->assertJsonPath('result', 'success');

        $this->send('POST', 'updateElevator', ['id' => $id, 'number' => 5])->assertJsonPath('result', 'success');
        $this->assertSame(5, (int) DB::table('elevators')->where('id', $id)->value('number'));

        $this->send('POST', 'deleteElevator', ['id' => $id])->assertJsonPath('result', 'success');
        $this->assertSame(0, DB::table('elevators')->count());
        $this->assertSame(0, DB::table('elevator_permissions')->count());
    }

    public function test_a_hotel_sees_and_changes_only_its_own_elevators()
    {
        $mine = $this->addElevator(1);
        $theirs = $this->addElevator(1, 'beta', 'B-RECEPTION');

        $this->assertCount(1, $this->send('GET', 'getElevators', [], 'A-RECEPTION')->json());
        $this->assertSame($mine, $this->send('GET', 'getElevators', [], 'A-RECEPTION')->json('0.id'));

        $this->send('POST', 'deleteElevator', ['id' => $theirs], 'A-RECEPTION')->assertJsonPath('result', 'failed');
        $this->send('POST', 'addElevatorPermissions', ['elevator_id' => $theirs, 'permission_id' => [1]], 'A-RECEPTION')->assertJsonPath('result', 'failed');
        $this->assertSame(2, DB::table('elevators')->count());
    }
}
