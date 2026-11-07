<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveHotel;
use App\Support\Tenant;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

class HotelResolutionTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $url = '/api/roomsManagement/getbuildings?my_token=T-alpha';

    public function test_a_request_that_names_no_hotel_is_refused()
    {
        $this->getJson($this->url)
             ->assertStatus(400)
             ->assertJson(['result' => 'failed']);
    }

    public function test_the_hotel_is_found_from_the_header()
    {
        $this->makeStaff($this->makeHotel('alpha'), 'T-alpha');
        $this->getJson($this->url, ['X-Hotel' => 'alpha'])->assertOk();
    }

    public function test_an_unknown_hotel_is_refused()
    {
        $this->getJson($this->url, ['X-Hotel' => 'nobody'])->assertStatus(400);
    }

    public function test_an_inactive_hotel_is_refused()
    {
        $this->makeHotel('closed', ['active' => false]);
        $this->getJson($this->url, ['X-Hotel' => 'closed'])->assertStatus(403);
    }

    public function test_the_hotel_is_found_from_the_domain()
    {
        $hotel = $this->makeHotel('alpha', ['domain' => 'alpha.example.test']);
        $this->makeStaff($hotel, 'T-alpha');
        $this->makeBuilding($hotel, 1, 'Alpha tower');

        $this->getJson('http://alpha.example.test'.$this->url)
             ->assertOk()
             ->assertJsonCount(1)
             ->assertJsonPath('0.buildingName', 'Alpha tower');
    }

    public function test_the_domain_wins_over_the_header()
    {
        $alpha = $this->makeHotel('alpha', ['domain' => 'alpha.example.test']);
        $beta = $this->makeHotel('beta');
        $this->makeStaff($alpha, 'T-alpha');
        $this->makeBuilding($alpha, 1, 'Alpha tower');
        $this->makeBuilding($beta, 1, 'Beta tower');

        $this->getJson('http://alpha.example.test'.$this->url, ['X-Hotel' => 'beta'])
             ->assertJsonPath('0.buildingName', 'Alpha tower');
    }

    public function test_the_default_hotel_from_the_configuration_is_used()
    {
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'T-alpha');
        config(['tenancy.default_hotel' => $hotel->id]);

        $this->getJson($this->url)->assertOk();
    }

    public function test_no_hotel_stays_active_after_the_request()
    {
        $this->makeStaff($this->makeHotel('alpha'), 'T-alpha');
        $this->getJson($this->url, ['X-Hotel' => 'alpha'])->assertOk();

        $this->assertFalse(Tenant::check());
    }

    public function test_a_changed_hotel_is_seen_straight_away()
    {
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'T-alpha');
        $this->getJson($this->url, ['X-Hotel' => 'alpha'])->assertOk();

        $hotel->update(['active' => false]);

        $this->getJson($this->url, ['X-Hotel' => 'alpha'])->assertStatus(403);
    }

    public function test_every_route_of_a_controller_resolves_the_hotel()
    {
        $router = app('router');
        $without = [];
        foreach (Route::getRoutes() as $route) {
          if (strpos($route->getActionName(), 'App\Http\Controllers') !== 0) {
            continue;
          }
          $middleware = $router->gatherRouteMiddleware($route);
          // the messages of a PMS are signed with the credential of a hotel, which names the hotel (VerifyPmsSignature)
          if (!in_array(ResolveHotel::class, $middleware) && !in_array(\App\Http\Middleware\VerifyPmsSignature::class, $middleware) && strpos($route->uri(), 'api/admin') !== 0 && strpos($route->uri(), 'api/installer') !== 0) {
            $without[] = $route->uri();
          }
        }

        $this->assertSame([], $without, 'These routes do not know which hotel they work for');
    }
}
