<?php

namespace Tests\Feature;

use App\Facades\Firebase;
use App\Http\Controllers\Users;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\FakesServiceAccount;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The server talks to the Firebase database with the key of the service account, so the
 * database itself can be closed to everybody else.
 */
class FirebaseDatabaseTest extends TestCase
{
    use RefreshDatabase, MakesHotels, FakesServiceAccount;

    private $url = 'https://test-database.firebaseio.com';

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

    private function fakeGoogle()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => Http::response(['ok' => true], 200),
        ]);
    }

    private function isOauth(Request $request): bool
    {
        return strpos($request->url(), 'oauth2.googleapis.com') !== false;
    }

    public function test_every_kind_of_call_carries_the_key_of_the_service_account()
    {
        $this->fakeGoogle();

        Firebase::get($this->url.'/hotel/B1.json');
        Firebase::put($this->url.'/hotel/B1.json', ['a' => 1]);
        Firebase::patch($this->url.'/hotel/B1.json', ['b' => 2]);
        Firebase::retry(3, 100)->patch($this->url.'/hotel/B1/F1.json', ['c' => 3]);
        Firebase::delete($this->url.'/hotel/B1/F2.json');

        $methods = [];
        Http::assertSent(function (Request $request) use (&$methods) {
          if ($this->isOauth($request)) {
            return false;
          }
          $this->assertTrue($request->hasHeader('Authorization', 'Bearer DB-TOKEN'), $request->method().' '.$request->url());
          $methods[] = $request->method();
          return true;
        });
        $this->assertSame(['GET', 'PUT', 'PATCH', 'PATCH', 'DELETE'], $methods);
    }

    public function test_the_key_asks_for_the_database_and_is_signed_by_the_service_account()
    {
        $publicKey = $this->fakeServiceAccount();
        $this->fakeGoogle();

        Firebase::get($this->url.'/x.json');

        $checked = false;
        Http::assertSent(function (Request $request) use ($publicKey, &$checked) {
          if (!$this->isOauth($request)) {
            return false;
          }
          [$header, $claims, $signature] = explode('.', $request['assertion']);
          $decode = fn ($part) => base64_decode(strtr($part, '-_', '+/'));
          $claimsData = json_decode($decode($claims), true);
          $this->assertSame('server@demo-project.iam.gserviceaccount.com', $claimsData['iss']);
          $scopes = explode(' ', $claimsData['scope']);
          $this->assertContains('https://www.googleapis.com/auth/firebase.database', $scopes);
          $this->assertContains('https://www.googleapis.com/auth/userinfo.email', $scopes);
          $this->assertSame(1, openssl_verify($header.'.'.$claims, $decode($signature), $publicKey, OPENSSL_ALGO_SHA256));
          $checked = true;
          return true;
        });
        $this->assertTrue($checked);
    }

    public function test_the_key_is_asked_for_once_and_reused()
    {
        $this->fakeGoogle();

        Firebase::get($this->url.'/a.json');
        Firebase::patch($this->url.'/b.json', ['x' => 1]);
        Firebase::delete($this->url.'/c.json');

        $logins = 0;
        Http::assertSent(function (Request $request) use (&$logins) {
          $logins += $this->isOauth($request) ? 1 : 0;
          return true;
        });
        $this->assertSame(1, $logins);
    }

    public function test_a_refused_key_is_replaced_by_the_next_call()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => Http::response(['error' => 'Permission denied'], 401),
        ]);

        $this->assertSame(401, Firebase::get($this->url.'/a.json')->status());
        Firebase::get($this->url.'/b.json');

        $logins = 0;
        Http::assertSent(function (Request $request) use (&$logins) {
          $logins += $this->isOauth($request) ? 1 : 0;
          return true;
        });
        $this->assertSame(2, $logins);
    }

    public function test_the_answer_is_the_normal_http_response_and_a_failed_try_is_repeated()
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'DB-TOKEN', 'expires_in' => 3600]),
          'test-database.firebaseio.com/*' => Http::sequence()->push(['error' => 'busy'], 500)->push(['name' => 'ok'], 200),
        ]);

        $response = Firebase::retry(3, 0)->patch($this->url.'/a.json', ['x' => 1]);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertTrue($response->successful());
        $this->assertSame('ok', $response->json('name'));
    }

    public function test_without_a_service_account_the_call_is_still_made_but_without_a_key()
    {
        config(['services.firebase.credentials_file' => null]);
        Http::fake(['*' => Http::response([], 200)]);

        $this->assertTrue(Firebase::get($this->url.'/a.json')->successful());

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => !$r->hasHeader('Authorization'));
    }

    public function test_nothing_is_sent_when_the_database_address_is_not_set()
    {
        config(['services.firebase.database_url' => null]);
        Http::fake();

        $response = Firebase::retry(3, 0)->patch('/apiTest/B1.json', ['x' => 1]);

        $this->assertFalse($response->successful());
        $this->assertSame(503, $response->status());
        $this->assertSame('Firebase is not configured', $response->json('error'));
        Http::assertNothingSent();
    }

    public function test_the_application_writes_with_the_key_into_the_path_of_the_hotel()
    {
        $this->fakeGoogle();
        $hotel = $this->makeHotel('alpha');
        $employee = $this->makeStaff($hotel, 'T-alpha', 1001, 'Service');

        Tenant::runAs($hotel, function () use ($employee) {
          app(Users::class)->addUserToFIrebase($employee);
        });

        Http::assertSent(function (Request $request) {
          return $request->method() === 'PUT'
              && $request->url() === 'https://test-database.firebaseio.com/fb-alpha/ServiceUsers/1001.json'
              && $request->hasHeader('Authorization', 'Bearer DB-TOKEN')
              && !isset($request['password']) && !isset($request['mytoken']);
        });
    }

    public function test_no_code_reaches_the_database_around_the_firebase_service()
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($files as $file) {
          if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
          }
          foreach (explode("\n", file_get_contents($file->getPathname())) as $number => $line) {
            if (strpos(trim($line), '//') === 0) {
              continue;
            }
            $this->assertDoesNotMatchRegularExpression('/Http::[^;]*firebaseUrl/', $line, $file->getFilename().':'.($number + 1));
            $this->assertStringNotContainsString('firebasedatabase.app', $line, $file->getFilename().':'.($number + 1));
          }
        }
    }

    public function test_every_path_of_a_hotel_is_a_child_of_its_one_node()
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        $kinds = [];
        foreach ($files as $file) {
          if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
          }
          foreach (explode("
", file_get_contents($file->getPathname())) as $number => $line) {
            if (strpos(trim($line), '//') === 0 || strpos($line, "projectName.'") === false) {
              continue;
            }
            $where = $file->getFilename().':'.($number + 1);
            // <prefix>/Rooms/B.. or <prefix>/ServiceUsers ... : always a slash, then a known child
            $this->assertMatchesRegularExpression("#projectName\.'/(Rooms/B|ProjectVariables|CardIssuers|ServiceUsers|ServerDevices)#", $line, $where);
            preg_match_all("#projectName\.'/([A-Za-z]+)#", $line, $found);
            $kinds = array_merge($kinds, $found[1]);
          }
        }
        $this->assertEqualsCanonicalizing(['Rooms', 'ProjectVariables', 'CardIssuers', 'ServiceUsers', 'ServerDevices'], array_values(array_unique($kinds)));
    }
}
