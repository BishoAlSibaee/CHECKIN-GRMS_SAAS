<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * Which routes need a login token is decided in the route files (middleware token:staff, token:device).
 * These tests go through every route, so a route can not be left open by mistake.
 */
class RouteProtectionTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        // hundreds of requests in a test: the limit of requests per minute is not what is looked at here
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        config(['tokens.limits.failures_per_minute' => 1000000]);
        Http::fake();
        $this->hotel = $this->makeHotel('alpha');
        $this->hotel->createDefaultSettings();
        $this->staff = [
          'ADMIN-TOKEN' => $this->makeStaff($this->hotel, 'ADMIN-TOKEN', 1001, 'Admin'),
          'CLEANER-TOKEN' => $this->makeStaff($this->hotel, 'CLEANER-TOKEN', 1002, 'Cleanup'),
        ];
    }

    private $staff = [];

    // a route such as logout ends the token it was called with: give the test staff their tokens back
    private function restoreTokens(): void
    {
        foreach ($this->staff as $token => $employee) {
          if ($employee->tokens()->count() == 0) {
            $employee->tokens()->create([
              'name' => 'test', 'token' => hash('sha256', $token), 'abilities' => ['staff', 'department:'.$employee->department],
              'hotel_id' => $this->hotel->id, 'expires_at' => null,
            ]);
          }
        }
    }

    // [uri, verb, departments] of the routes with the middleware token:<kind>
    private function routesWith(string $kind): array
    {
        $found = [];
        foreach (Route::getRoutes() as $route) {
          foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && strpos($middleware, 'token:'.$kind) === 0) {
              // token:staff,Admin,Reception  or  token:staff|guest  (the part after | is another kind that is let in as well)
              $rest = explode('|', substr($middleware, strlen('token:'.$kind)))[0];
              $departments = array_values(array_filter(explode(',', $rest)));
              $found[] = [$route->uri(), $route->methods()[0], $departments, $middleware];
            }
          }
        }
        return $found;
    }

    private function request(string $verb, string $uri, array $data = [], array $headers = [])
    {
        return $this->json($verb, '/'.$uri, $data, array_merge(['X-Hotel' => 'alpha'], $headers));
    }

    public function test_the_routes_for_staff_refuse_a_request_without_a_good_token()
    {
        $routes = $this->routesWith('staff');
        $this->assertGreaterThan(100, count($routes));

        foreach ($routes as [$uri, $verb]) {
          $this->request($verb, $uri)->assertStatus(401);
          $this->request($verb, $uri, ['my_token' => 'guess'])->assertStatus(401);
          $this->request($verb, $uri, ['my_token' => 'ADMIN-TOKEN'], ['X-Hotel' => 'nobody'])->assertStatus(400);   // no such hotel
        }
    }

    public function test_the_routes_for_staff_accept_a_staff_member_and_the_ones_for_some_departments_refuse_the_others()
    {
        $crashed = [];
        foreach ($this->routesWith('staff') as [$uri, $verb, $departments]) {
          $bearer = ['Authorization' => 'Bearer ADMIN-TOKEN'];

          $this->restoreTokens();
          $asAdmin = $this->request($verb, $uri, [], $bearer);
          $this->assertNotContains($asAdmin->status(), [401, 403], "$verb $uri refused a staff member of the department Admin");
          // a request with no data is answered with a refusal of its data, never with a crash (a class that does not exist, a missing column...)
          if ($asAdmin->status() >= 500 && $asAdmin->exception !== null) {   // an exception, not an answer the route chose (503 when a service is not set up)
            $crashed[] = "$verb $uri: ".substr(strtok((string) $asAdmin->exception, "
"), 0, 250);
          }

          // the token in the old field my_token works as before
          $this->restoreTokens();
          $this->assertNotContains($this->request($verb, $uri, ['my_token' => 'ADMIN-TOKEN'])->status(), [401, 403], "$verb $uri with my_token");

          if (count($departments) > 0 && !in_array('Cleanup', $departments)) {
            $this->restoreTokens();
            $this->request($verb, $uri, ['my_token' => 'CLEANER-TOKEN'])->assertStatus(403);
          }
        }
        $this->assertSame([], $crashed, 'routes that crash when they are called without data');
    }

    public function test_the_routes_for_control_devices_refuse_a_request_without_a_token_once_enforced()
    {
        config(['tokens.modes.device' => 'enforce']);
        $routes = $this->routesWith('device');
        $this->assertGreaterThanOrEqual(35, count($routes));

        foreach ($routes as [$uri, $verb, , $middleware]) {
          $this->request($verb, $uri)->assertStatus(401);
          // a staff token is not a device token (except on the routes made for both: token:device|staff)
          if (strpos($middleware, '|staff') === false) {
            $this->request($verb, $uri, ['my_token' => 'ADMIN-TOKEN'])->assertStatus(401);
          }
        }
    }

    public function test_the_routes_for_room_tablets_accept_only_the_token_of_their_own_room()
    {
        config(['tokens.modes.room' => 'enforce', 'tokens.modes.device' => 'enforce']);
        $service = app(\App\Services\TokenService::class);
        $rooms = [];
        foreach ([101, 102] as $number) {
          $rooms[$number] = $this->makeRoom($this->hotel, $number);
        }
        $mine = $service->issueRoomToken($rooms[101])['token'];
        $routes = $this->routesWith('room');
        $this->assertGreaterThanOrEqual(8, count($routes));

        foreach ($routes as [$uri, $verb]) {
          $this->request($verb, $uri, ['room_id' => $rooms[101]->id])->assertStatus(401);
          $this->request($verb, $uri, ['room_id' => $rooms[101]->id, 'my_token' => 'guess'])->assertStatus(401);
          // a staff token is not a room token
          $this->request($verb, $uri, ['room_id' => $rooms[101]->id, 'my_token' => 'ADMIN-TOKEN'])->assertStatus(401);
          // the token of another room
          $this->request($verb, $uri, ['room_id' => $rooms[102]->id, 'my_token' => $mine])->assertStatus(403);
          // its own room
          $this->assertNotContains($this->request($verb, $uri, ['room_id' => $rooms[101]->id], ['Authorization' => 'Bearer '.$mine])->status(), [401, 403], "$verb $uri");
        }

        // a new token for the room ends the old one
        $new = $service->issueRoomToken($rooms[101])['token'];
        $this->request('POST', 'api/roomsManagement/logoutRoom', ['room_id' => $rooms[101]->id, 'my_token' => $mine])->assertStatus(401);
        $this->request('POST', 'api/roomsManagement/logoutRoom', ['room_id' => $rooms[101]->id, 'my_token' => $new])->assertOk();
    }

    public function test_reception_gives_a_room_its_token_and_the_cleaner_can_not()
    {
        $room = $this->makeRoom($this->hotel, 201);

        $this->request('POST', 'api/roomsManagement/issueRoomToken', ['room_id' => $room->id, 'my_token' => 'CLEANER-TOKEN'])->assertStatus(403);
        $response = $this->request('POST', 'api/roomsManagement/issueRoomToken', ['room_id' => $room->id, 'my_token' => 'ADMIN-TOKEN'])->assertOk();
        $this->assertNotEmpty($response->json('token'));
        $this->assertSame(2, $room->tokens()->count());   // the token and its refresh token
        // only a hash is kept
        $this->assertNotSame($response->json('token'), $room->tokens()->value('token'));
        $this->assertNotEmpty($response->json('refresh_token'));
    }

    public function test_the_list_of_open_routes_is_exact()
    {
        $ledger = require base_path('tests/ledgers/open-routes.php');
        $listed = array_merge($ledger['public'], $ledger['pending']);

        $open = [];
        foreach (Route::getRoutes() as $route) {
          $action = $route->getActionName();
          if (strpos($action, 'App\\Http\\Controllers') !== 0) {
            continue;
          }
          $protected = false;
          foreach ($route->gatherMiddleware() as $middleware) {
            // a PMS signs what it sends (pms.signed), an operator has a session (operator, see AdminAuthTest); the others carry a login token
            if (is_string($middleware) && (strpos($middleware, 'token:') === 0 || $middleware === 'pms.signed' || $middleware === 'operator' || $middleware === 'installer')) {
              $protected = true;
            }
          }
          if (!$protected) {
            $open[] = $route->methods()[0].' '.$route->uri();
          }
        }

        sort($open);
        sort($listed);
        $this->assertSame([], array_values(array_diff($open, $listed)), 'These routes are open and not on the list: protect them (token:staff, token:device ...) or add them on purpose');
        $this->assertSame([], array_values(array_diff($listed, $open)), 'These routes are on the list of open routes but are protected (or gone): take them off the list');
    }

    public function test_no_controller_checks_the_token_itself_any_more()
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path('Http/Controllers')));
        foreach ($files as $file) {
          if ($file->isFile() && $file->getExtension() === 'php') {
            foreach (explode("\n", file_get_contents($file->getPathname())) as $number => $line) {
              if (strpos(trim($line), '//') === 0) {
                continue;
              }
              $this->assertStringNotContainsString('Users::checkAuth(', $line, $file->getFilename().':'.($number + 1).' checks the token itself, ask for it in the route file');
            }
          }
        }
        $this->assertTrue(class_exists(RequireToken::class));
    }
}
