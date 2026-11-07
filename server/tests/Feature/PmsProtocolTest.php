<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Who is in charge of the reservations of a hotel: the first link (legacy), the contract (v1), and the reception of GRMS (docs/pms-contract.md, sections 1 and 9).
 */
class PmsProtocolTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->makeStaff($this->hotel, 'RECEPTION', 1001, 'Reception');
        $this->room = $this->makeRoom($this->hotel, 101);
    }

    private function mode(array $options)
    {
        Artisan::call('pms:mode', ['hotel' => 'alpha'] + $options);
    }

    private function send(string $route, array $data = [], string $token = 'RECEPTION')
    {
        return $this->postJson('/api/reservations/'.$route, $data + ($token ? ['my_token' => $token] : []), ['X-Hotel' => 'alpha']);
    }

    private function reception(): array
    {
        return ['addRoomReservation', 'addSuiteReservation', 'extendStay', 'cancelUpcomingReservation', 'activateReservation', 'moveRoom', 'checkoutReservation'];
    }

    private function legacy(): array
    {
        return ['setReservationApi', 'checkoutApi', 'extendReservationApi', 'setRoomAvailableApi', 'setRoomOutOfServiceApi'];
    }

    public function test_a_hotel_without_a_pms_works_as_always()
    {
        foreach ($this->reception() as $route) {
          $this->assertNotSame(409, $this->send($route)->status(), $route);
        }
        foreach ($this->legacy() as $route) {
          $this->assertNotSame(409, $this->send($route)->status(), $route);
        }
    }

    public function test_a_linked_hotel_does_not_let_its_reception_change_what_the_pms_owns()
    {
        $this->mode(['--protocol' => 'v1', '--reservations' => 'live']);

        foreach ($this->reception() as $route) {
          $this->send($route)->assertStatus(409)->assertJsonPath('reason', 'managed_by_pms');
        }
        // a caller that is not logged in is told that first
        $this->send('moveRoom', [], '')->assertStatus(401);
        // the rest of the reception works: the orders, the rooms
        $this->assertNotSame(409, $this->send('prepareRoom', ['room_id' => $this->room->id])->status());
    }

    public function test_while_the_flow_is_in_shadow_the_reception_still_works()
    {
        $this->mode(['--protocol' => 'v1', '--reservations' => 'shadow']);
        foreach ($this->reception() as $route) {
          $this->assertNotSame(409, $this->send($route)->status(), $route);
        }
    }

    public function test_a_hotel_on_the_new_protocol_closes_the_routes_of_the_first_link()
    {
        $this->mode(['--protocol' => 'v1']);
        foreach ($this->legacy() as $route) {
          $this->send($route)->assertStatus(409)->assertJsonPath('reason', 'other_protocol');
        }
        // and back: the same change in the other direction
        $this->mode(['--protocol' => 'legacy']);
        foreach ($this->legacy() as $route) {
          $this->assertNotSame(409, $this->send($route)->status(), $route);
        }
    }

    public function test_the_setting_of_one_hotel_does_not_touch_another()
    {
        $beta = $this->makeHotel('beta');
        $this->makeStaff($beta, 'BETA', 1001, 'Reception');
        $this->mode(['--protocol' => 'v1', '--reservations' => 'live']);

        $this->assertNotSame(409, $this->postJson('/api/reservations/moveRoom', ['my_token' => 'BETA'], ['X-Hotel' => 'beta'])->status());
        $this->assertNotSame(409, $this->postJson('/api/reservations/setReservationApi', ['my_token' => 'BETA'], ['X-Hotel' => 'beta'])->status());
    }

    public function test_the_settings_tell_the_reception_app_whether_the_hotel_is_linked_and_still_hide_the_secrets()
    {
        $answer = $this->getJson('/api/roomsManagement/getProjectVariables?my_token=RECEPTION', ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertFalse($answer->json('pms_linked'));

        $this->mode(['--protocol' => 'v1', '--reservations' => 'shadow']);
        $this->assertFalse($this->getJson('/api/roomsManagement/getProjectVariables?my_token=RECEPTION', ['X-Hotel' => 'alpha'])->json('pms_linked'));

        $this->mode(['--reservations' => 'live']);
        $answer = $this->getJson('/api/roomsManagement/getProjectVariables?my_token=RECEPTION', ['X-Hotel' => 'alpha'])->assertOk();
        $this->assertTrue($answer->json('pms_linked'));
        $this->assertArrayNotHasKey('TuyaClientSecret', $answer->json());
        $this->assertArrayNotHasKey('projectPassword', $answer->json());
        $this->assertArrayHasKey('GuestApp', $answer->json());
    }
}
