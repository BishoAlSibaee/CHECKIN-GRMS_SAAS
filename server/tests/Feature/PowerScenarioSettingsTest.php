<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The power scenario of the control device can be stopped for the whole hotel and can be limited to the booked rooms, from the settings of the reception.
 */
class PowerScenarioSettingsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    protected function setUp(): void
    {
        parent::setUp();
        $hotel = $this->makeHotel('alpha', ['name' => 'Alpha Palace']);
        $hotel->createDefaultSettings();
        $this->makeStaff($hotel, 'T-alpha', 1001, 'Reception');
    }

    private function setting(string $what, int $status)
    {
        return $this->postJson('/api/reservations/'.$what, ['new_status' => $status, 'my_token' => 'T-alpha'], ['X-Hotel' => 'alpha']);
    }

    public function test_a_new_hotel_has_the_scenario_on_and_limited_to_the_booked_rooms()
    {
        $row = DB::table('projectsvariables')->first();
        $this->assertSame(1, (int) $row->PowerScenarioActive);
        $this->assertSame(1, (int) $row->PowerScenarioBookedOnly);
    }

    public function test_the_scenario_is_stopped_and_started_again_and_the_control_devices_are_told()
    {
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);

        $this->setting('setPowerScenarioActive', 0)->assertJsonPath('result', 'success');
        $this->assertSame(0, (int) DB::table('projectsvariables')->value('PowerScenarioActive'));
        Http::assertSent(function (Request $request) {
            return $request->method() === 'PATCH' && strpos($request->url(), 'alpha/ProjectVariables.json') !== false && $request['PowerScenarioActive'] === 0;
        });

        $this->setting('setPowerScenarioActive', 1)->assertJsonPath('result', 'success');
        $this->assertSame(1, (int) DB::table('projectsvariables')->value('PowerScenarioActive'));
    }

    public function test_the_scenario_is_limited_to_the_booked_rooms_or_opened_to_all()
    {
        Http::fake(['*firebaseio.com/*' => Http::response(['ok' => true]), '*googleapis.com/*' => Http::response([])]);

        $this->setting('setPowerScenarioBookedOnly', 0)->assertJsonPath('result', 'success');
        $this->assertSame(0, (int) DB::table('projectsvariables')->value('PowerScenarioBookedOnly'));
        $this->setting('setPowerScenarioBookedOnly', 1)->assertJsonPath('result', 'success');
        $this->assertSame(1, (int) DB::table('projectsvariables')->value('PowerScenarioBookedOnly'));
    }

    public function test_the_settings_are_in_what_the_apps_read_and_a_wrong_value_is_refused()
    {
        $this->setting('setPowerScenarioActive', 5)->assertJsonPath('result', 'failed');
        $this->getJson('/api/roomsManagement/getProjectVariables?my_token=T-alpha', ['X-Hotel' => 'alpha'])
          ->assertJsonPath('PowerScenarioActive', 1)->assertJsonPath('PowerScenarioBookedOnly', 1);
    }
}
