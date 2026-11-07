<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The types of rooms of a hotel: added, renamed, listed and deleted by reception; a name is used once in a hotel.
 */
class RoomTypesTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $alpha = $this->makeHotel('alpha', ['name' => 'Alpha Inn']);
        $beta = $this->makeHotel('beta');
        $this->makeStaff($alpha, 'A-RECEPTION', 1001, 'Reception');
        $this->makeStaff($alpha, 'A-CLEANER', 1002, 'Cleanup');
        $this->makeStaff($beta, 'B-RECEPTION', 1001, 'Reception');
    }

    private function send(string $route, array $data = [], string $token = 'A-RECEPTION', string $hotel = 'alpha', string $verb = 'POST')
    {
        return $this->json($verb, '/api/roomsManagement/'.$route, $data + ['my_token' => $token], ['X-Hotel' => $hotel]);
    }

    public function test_reception_adds_renames_lists_and_deletes_a_room_type()
    {
        $added = $this->send('addRoomType', ['room_type' => 'Deluxe'])->assertOk();
        $this->assertSame('success', $added->json('result'));
        $id = $added->json('roomType.id');
        $this->assertSame('Alpha Inn', DB::table('roomtypes')->where('id', $id)->value('hotel'));

        $this->send('modifyRoomType', ['room_type_id' => $id, 'room_type' => 'Suite Deluxe'])->assertJsonPath('result', 'success');
        $this->assertSame(['Suite Deluxe'], array_column($this->send('getRoomTypes', [], 'A-RECEPTION', 'alpha', 'GET')->json(), 'type'));

        // the old address (DELETE) and the new one (POST) both work
        $this->send('deleteroomtype', ['room_type_id' => $id], 'A-RECEPTION', 'alpha', 'POST')->assertJsonPath('result', 'success');
        $this->assertSame(0, DB::table('roomtypes')->count());
        $second = $this->send('addRoomType', ['room_type' => 'Twin'])->json('roomType.id');
        $this->send('deleteroomtype', ['room_type_id' => $second], 'A-RECEPTION', 'alpha', 'DELETE')->assertJsonPath('result', 'success');
    }

    public function test_a_name_is_used_once_in_a_hotel_but_two_hotels_can_use_the_same()
    {
        $this->send('addRoomType', ['room_type' => 'Standard'])->assertJsonPath('result', 'success');
        $this->send('addRoomType', ['room_type' => ' Standard '])->assertJsonPath('result', 'failed');
        $this->send('addRoomType', ['room_type' => 'Standard'], 'B-RECEPTION', 'beta')->assertJsonPath('result', 'success');

        $other = $this->send('addRoomType', ['room_type' => 'Twin'])->json('roomType.id');
        $this->send('modifyRoomType', ['room_type_id' => $other, 'room_type' => 'Standard'])->assertJsonPath('result', 'failed');
        // keeping the own name is not a duplicate
        $this->send('modifyRoomType', ['room_type_id' => $other, 'room_type' => 'Twin'])->assertJsonPath('result', 'success');
    }

    public function test_a_hotel_can_not_change_the_room_type_of_another_hotel()
    {
        $theirs = $this->send('addRoomType', ['room_type' => 'Standard'], 'B-RECEPTION', 'beta')->json('roomType.id');

        $this->send('modifyRoomType', ['room_type_id' => $theirs, 'room_type' => 'Hacked'])->assertJsonPath('result', 'failed');
        $this->send('deleteroomtype', ['room_type_id' => $theirs])->assertJsonPath('result', 'failed');
        $this->assertSame('Standard', DB::table('roomtypes')->where('id', $theirs)->value('type'));
    }

    public function test_only_reception_and_administrators_add_or_rename_and_data_is_checked()
    {
        $this->send('addRoomType', ['room_type' => 'X'], 'A-CLEANER')->assertStatus(403);
        $this->send('modifyRoomType', ['room_type_id' => 1, 'room_type' => 'X'], 'A-CLEANER')->assertStatus(403);
        $this->postJson('/api/roomsManagement/addRoomType', ['room_type' => 'X'], ['X-Hotel' => 'alpha'])->assertStatus(401);

        $this->send('addRoomType', [])->assertJsonPath('result', 'failed');
        $this->send('addRoomType', ['room_type' => str_repeat('a', 101)])->assertJsonPath('result', 'failed');
        $this->send('modifyRoomType', ['room_type_id' => 999, 'room_type' => 'X'])->assertJsonPath('result', 'failed');
        $this->assertSame(0, DB::table('roomtypes')->count());
    }
}
