<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesServiceAccount;
use Tests\TestCase;

class FirebaseCheckTest extends TestCase
{
    use FakesServiceAccount;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->fakeServiceAccount();
    }

    protected function tearDown(): void
    {
        $this->removeServiceAccount();
        parent::tearDown();
    }

    // a database that answers a request with a key and refuses one without
    private function closedDatabase()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => function (Request $request) {
            if (!$request->hasHeader('Authorization')) {
              return Http::response(['error' => 'Permission denied'], 401);
            }
            return $request->method() === 'GET' ? Http::response(['time' => 'now']) : Http::response(null, 200);
          },
        ]);
    }

    public function test_a_closed_database_that_accepts_the_server_passes()
    {
        $this->closedDatabase();

        $this->artisan('firebase:check')->assertExitCode(0);

        // the probe was removed again
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && strpos($r->url(), '/_check/') !== false);
    }

    public function test_an_open_database_fails()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => Http::response(['time' => 'now'], 200),
        ]);

        $this->artisan('firebase:check')->assertExitCode(1);
    }

    public function test_a_database_that_refuses_the_server_fails()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => Http::response(['error' => 'Permission denied'], 401),
        ]);

        $this->artisan('firebase:check')->assertExitCode(1);
    }

    public function test_it_stops_when_the_database_or_the_account_is_not_set()
    {
        Http::fake();
        config(['services.firebase.database_url' => null]);
        $this->artisan('firebase:check')->assertExitCode(1);

        config(['services.firebase.database_url' => 'https://test-database.firebaseio.com', 'services.firebase.credentials_file' => null]);
        $this->artisan('firebase:check')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_the_latency_command_times_the_calls_and_removes_its_probe()
    {
        $this->closedDatabase();

        $this->artisan('firebase:latency', ['--calls' => 4])->assertExitCode(0);

        $puts = 0;
        Http::assertSent(function (Request $r) use (&$puts) {
          $puts += ($r->method() === 'PUT' && strpos($r->url(), '/_latency/') !== false) ? 1 : 0;
          return true;
        });
        $this->assertSame(4, $puts);
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && strpos($r->url(), '/_latency/') !== false);
    }

    public function test_the_latency_command_stops_when_the_database_refuses_or_is_not_set()
    {
        Http::fake(['*' => Http::response(['error' => 'denied'], 401)]);
        $this->artisan('firebase:latency')->assertExitCode(1);

        config(['services.firebase.database_url' => null]);
        $this->artisan('firebase:latency')->assertExitCode(1);
    }
}
