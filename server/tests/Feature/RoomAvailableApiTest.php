<?php

namespace Tests\Feature;

use App\Models\Serviceorder;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The PMS tells GRMS that a room is ready after housekeeping (setRoomAvailableApi).
 */
class RoomAvailableApiTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);
        $this->hotel = $this->makeHotel('alpha');
        $this->makeStaff($this->hotel, 'PMS-TOKEN', 1001, 'Reception');
        $this->room = $this->makeRoom($this->hotel, 101);
        DB::table('rooms')->where('id', $this->room->id)->update(['roomStatus' => 3]);
    }

    private function order(string $dep, int $status, int $employee = 0, int $answeredAt = 0): int
    {
        return Tenant::runAs($this->hotel, function () use ($dep, $status, $employee, $answeredAt) {
          $o = new Serviceorder();
          $o->roomNumber = 101; $o->Reservation = 1; $o->RorS = 1; $o->dep = $dep; $o->dateTime = 1000; $o->orderText = '';
          $o->status = $status; $o->responseDateTime = $answeredAt; $o->responseEmployee = $employee;
          $o->save();
          return $o->id;
        });
    }

    private function send(array $data, string $token = 'PMS-TOKEN')
    {
        return $this->postJson('/api/reservations/setRoomAvailableApi', $data + ['my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    public function test_the_room_becomes_ready_and_only_the_open_orders_are_closed()
    {
        $open = $this->order('Cleanup', 0);
        $history = $this->order('Laundry', 1, 555, 4242);

        $this->send(['room_number' => '101', 'jobNumber' => '1001'])->assertJsonPath('result', 'success');

        $this->assertSame(1, (int) DB::table('rooms')->where('id', $this->room->id)->value('roomStatus'));
        $closed = DB::table('serviceorders')->where('id', $open)->first();
        $this->assertSame(1, (int) $closed->status);
        $this->assertSame(1001, (int) $closed->responseEmployee);
        $this->assertGreaterThan(0, (int) $closed->responseDateTime);
        // what was answered before stays as it was
        $old = DB::table('serviceorders')->where('id', $history)->first();
        $this->assertSame(555, (int) $old->responseEmployee);
        $this->assertSame(4242, (int) $old->responseDateTime);
    }

    public function test_a_caller_without_an_employee_or_with_an_unknown_one_is_not_refused_and_the_orders_have_no_name()
    {
        $one = $this->order('Cleanup', 0);
        $this->send(['room_number' => '101'])->assertJsonPath('result', 'success');
        $this->assertSame(0, (int) DB::table('serviceorders')->where('id', $one)->value('responseEmployee'));

        DB::table('rooms')->where('id', $this->room->id)->update(['roomStatus' => 3]);
        $two = $this->order('Cleanup', 0);
        $this->send(['room_number' => '101', 'jobNumber' => '201'])->assertJsonPath('result', 'success');
        $this->assertSame(0, (int) DB::table('serviceorders')->where('id', $two)->value('responseEmployee'));
        $this->assertSame(1, (int) DB::table('serviceorders')->where('id', $two)->value('status'));
    }

    public function test_only_a_room_that_needs_preparing_is_made_ready_and_the_call_needs_a_login()
    {
        DB::table('rooms')->where('id', $this->room->id)->update(['roomStatus' => 2]);
        $this->send(['room_number' => '101'])->assertJsonPath('result', 'failed');

        $this->send(['room_number' => '999'])->assertStatus(404);
        $this->send(['room_number' => '101'], 'guess')->assertStatus(401);
        $this->postJson('/api/reservations/setRoomAvailableApi', ['room_number' => '101'], ['X-Hotel' => 'alpha'])->assertStatus(401);
    }
}
