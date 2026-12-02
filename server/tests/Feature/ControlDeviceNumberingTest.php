<?php

namespace Tests\Feature;

use App\Http\Controllers\ControlDevices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * A hotel can have any number of control devices. A new one takes the smallest free number: the number of a deleted device is given again
 * before a new number is opened. Numbers 1-10 keep their old names (First ... Tenth), after them: Device11, Device12...
 */
class ControlDeviceNumberingTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.staff' => 'enforce', 'tokens.modes.device' => 'enforce']);
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
        $this->makeStaff($this->alpha, 'RECEPTION', 8001, 'Reception');
        $this->makeStaff($this->beta, 'RECEPTION-B', 8002, 'Reception');
    }

    private function add(string $hotel = 'alpha'): array
    {
        $token = $hotel === 'alpha' ? 'RECEPTION' : 'RECEPTION-B';
        $r = $this->getJson('/api/roomsManagement/addControlDevice?my_token='.$token, ['X-Hotel' => $hotel]);
        $r->assertJsonPath('result', 'success');
        return $r->json('device');
    }

    private function remove(int $id, string $hotel = 'alpha'): void
    {
        $token = $hotel === 'alpha' ? 'RECEPTION' : 'RECEPTION-B';
        $this->postJson('/api/roomsManagement/deleteControlDevice', ['device_id' => $id, 'my_token' => $token], ['X-Hotel' => $hotel])->assertJsonPath('result', 'success');
    }

    private function names(int $hotelId): array
    {
        return DB::table('serverdevices')->where('hotel_id', $hotelId)->orderBy('id')->pluck('name')->all();
    }

    public function test_the_numbers_follow_the_devices_that_are_there()
    {
        $one = $this->add(); $two = $this->add(); $three = $this->add(); $four = $this->add();
        $this->assertSame(['First', 'Second', 'Third', 'Forth'], [$one['name'], $two['name'], $three['name'], $four['name']]);

        $this->remove($three['id']);
        $again = $this->add();
        $this->assertSame('Third', $again['name'], 'the deleted number 3 is given again, not 5');
        $this->assertSame('Fifth', $this->add()['name']);
    }

    public function test_the_gaps_are_filled_one_by_one_from_the_smallest()
    {
        $d = [];
        for ($i = 0; $i < 6; $i++) { $d[$i] = $this->add(); }
        $this->remove($d[4]['id']); // 5
        $this->remove($d[1]['id']); // 2
        $this->assertSame('Second', $this->add()['name']);
        $this->assertSame('Fifth', $this->add()['name']);
        $this->assertSame('Seventh', $this->add()['name']);
    }

    public function test_there_is_no_limit_after_ten()
    {
        $names = [];
        for ($i = 0; $i < 12; $i++) { $names[] = $this->add()['name']; }
        $this->assertSame(['First', 'Second', 'Third', 'Forth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth', 'Device11', 'Device12'], $names);
        $this->assertCount(12, array_unique($names), 'no name is used twice');

        $eleven = DB::table('serverdevices')->where('name', 'Device11')->value('id');
        $this->remove($eleven);
        $this->assertSame('Device11', $this->add()['name']);
        $this->assertSame('Device13', $this->add()['name']);
    }

    public function test_every_hotel_has_its_own_numbers()
    {
        $this->add(); $this->add();
        $this->assertSame('First', $this->add('beta')['name']);
        $this->assertSame('Third', $this->add()['name']);
    }

    public function test_the_naming_rules()
    {
        $this->assertSame(1, ControlDevices::nextDeviceNumber([]));
        $this->assertSame(3, ControlDevices::nextDeviceNumber(['First', 'Second', 'Forth']));
        $this->assertSame(1, ControlDevices::nextDeviceNumber(['Lobby', 'device5', 'Device0']), 'names this numbering did not make are ignored');
        $this->assertSame(12, ControlDevices::nextDeviceNumber(['First', 'Second', 'Third', 'Forth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth', 'Device11']));
        $this->assertSame('Device25', ControlDevices::deviceName(25));
        $this->assertSame(25, ControlDevices::deviceNumber('Device25'));
        $this->assertSame(4, ControlDevices::deviceNumber('Forth'));
    }
}
