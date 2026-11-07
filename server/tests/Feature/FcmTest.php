<?php

namespace Tests\Feature;

use App\Http\Controllers\Reservations;
use App\Services\FcmService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmTest extends TestCase
{
    private $file;
    private $publicKey;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        // a service account file with a key made just for the test
        // PHP on some machines has no OpenSSL configuration file, so give it a minimal one
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]
distinguished_name=dn
[dn]
");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $privateKey, null, $options);
        @unlink($config);
        $this->publicKey = openssl_pkey_get_details($key)['key'];

        $this->file = 'json/fcm-test-'.uniqid().'.json';
        File::ensureDirectoryExists(storage_path('app/json'));
        file_put_contents(storage_path('app/'.$this->file), json_encode([
          'project_id' => 'demo-project',
          'client_email' => 'push@demo-project.iam.gserviceaccount.com',
          'private_key' => $privateKey,
          'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.firebase.credentials_file' => $this->file]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.$this->file));
        parent::tearDown();
    }

    private function fakeGoogle($send = null)
    {
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ACCESS-1', 'expires_in' => 3600]),
          'fcm.googleapis.com/*' => $send ?: Http::response(['name' => 'projects/demo-project/messages/42']),
        ]);
    }

    private function isOauth(Request $request): bool
    {
        return strpos($request->url(), 'oauth2.googleapis.com') !== false;
    }

    public function test_the_login_is_signed_with_the_key_of_the_service_account()
    {
        $this->fakeGoogle();
        app(FcmService::class)->send('device-token', ['a' => 'b']);

        $checked = false;
        Http::assertSent(function (Request $request) use (&$checked) {
          if (!$this->isOauth($request)) {
            return false;
          }
          $this->assertSame('urn:ietf:params:oauth:grant-type:jwt-bearer', $request['grant_type']);
          [$header, $claims, $signature] = explode('.', $request['assertion']);
          $decode = fn ($part) => base64_decode(strtr($part, '-_', '+/'));

          $this->assertSame(['alg' => 'RS256', 'typ' => 'JWT'], json_decode($decode($header), true));
          $claims = json_decode($decode($claims), true);
          $this->assertSame('push@demo-project.iam.gserviceaccount.com', $claims['iss']);
          $this->assertSame('https://www.googleapis.com/auth/firebase.messaging', $claims['scope']);
          $this->assertSame('https://oauth2.googleapis.com/token', $claims['aud']);
          $this->assertSame(3600, $claims['exp'] - $claims['iat']);
          // only the owner of the private key could have made this signature
          $this->assertSame(1, openssl_verify($header.'.'.explode('.', $request['assertion'])[1], $decode($signature), $this->publicKey, OPENSSL_ALGO_SHA256));
          $checked = true;
          return true;
        });
        $this->assertTrue($checked);
    }

    public function test_the_message_is_sent_to_the_project_of_the_account_with_text_values()
    {
        $this->fakeGoogle();

        $answer = app(FcmService::class)->send('"device-token"', ['room' => 101, 'on' => true, 'list' => [1, 2]], ['title' => 'T', 'body' => 'B']);

        $this->assertSame(1, $answer['success']);
        $this->assertSame('projects/demo-project/messages/42', $answer['results'][0]['message_id']);
        Http::assertSent(function (Request $request) {
          if ($this->isOauth($request)) {
            return false;
          }
          return $request->url() === 'https://fcm.googleapis.com/v1/projects/demo-project/messages:send'
              && $request->hasHeader('Authorization', 'Bearer ACCESS-1')
              && $request['message'] === [
                'token' => 'device-token',
                'android' => ['priority' => 'HIGH'],
                'data' => ['room' => '101', 'on' => 'true', 'list' => '[1,2]'],
                'notification' => ['title' => 'T', 'body' => 'B'],
              ];
        });
    }

    public function test_a_message_wakes_a_sleeping_phone_unless_told_otherwise()
    {
        $this->fakeGoogle();
        $fcm = app(FcmService::class);

        $fcm->send('t1', ['a' => '1']);
        $fcm->send('t2', ['a' => '1'], null, ['priority' => 'normal', 'ttl' => 90]);

        $android = [];
        Http::assertSent(function (Request $request) use (&$android) {
          if (!$this->isOauth($request)) {
            $android[] = $request['message']['android'];
          }
          return true;
        });
        $this->assertSame(['priority' => 'HIGH'], $android[0]);
        $this->assertSame(['priority' => 'NORMAL', 'ttl' => '90s'], $android[1]);
    }

    public function test_the_push_test_command_reports_what_firebase_answered()
    {
        $this->fakeGoogle();
        $this->artisan('push:test', ['token' => 'device-token', '--message' => 'hello'])->assertExitCode(0);
        Http::assertSent(fn (Request $r) => !$this->isOauth($r) && $r['message']['notification'] === ['title' => 'GRMS test', 'body' => 'hello'] && $r['message']['android']['priority'] === 'HIGH');

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
          'oauth2.googleapis.com/*' => Http::response(['access_token' => 'A', 'expires_in' => 3600]),
          'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'INVALID_ARGUMENT', 'details' => [['errorCode' => 'INVALID_ARGUMENT']]]], 400),
        ]);
        $this->artisan('push:test', ['token' => 'bad', '--data-only' => true])->assertExitCode(1);

        config(['services.firebase.credentials_file' => 'json/none.json']);
        $this->artisan('push:test', ['token' => 'x'])->assertExitCode(1);
    }

    public function test_the_access_key_is_asked_for_once_and_reused()
    {
        $this->fakeGoogle();
        $fcm = app(FcmService::class);

        $fcm->send('t1', ['a' => '1']);
        $fcm->send('t2', ['a' => '2']);
        app(FcmService::class)->send('t3', ['a' => '3']);

        $logins = 0;
        Http::assertSent(function (Request $request) use (&$logins) {
          $logins += $this->isOauth($request) ? 1 : 0;
          return true;
        });
        $this->assertSame(1, $logins);
        Http::assertSentCount(4);
    }

    public function test_a_refused_key_is_replaced_by_the_next_call()
    {
        $this->fakeGoogle(Http::response(['error' => ['status' => 'UNAUTHENTICATED']], 401));
        $first = app(FcmService::class)->send('t1', ['a' => '1']);
        $this->assertSame('UNAUTHENTICATED', $first['results'][0]['error']);

        app(FcmService::class)->send('t2', ['a' => '2']);

        $logins = 0;
        Http::assertSent(function (Request $request) use (&$logins) {
          $logins += $this->isOauth($request) ? 1 : 0;
          return true;
        });
        $this->assertSame(2, $logins);
    }

    public function test_a_device_that_is_gone_is_reported_in_the_old_shape()
    {
        $this->fakeGoogle(Http::response(['error' => [
          'code' => 404, 'status' => 'NOT_FOUND',
          'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']],
        ]], 404));

        $answer = app(FcmService::class)->send('old-token', ['a' => '1']);

        $this->assertSame(0, $answer['success']);
        $this->assertSame(1, $answer['failure']);
        $this->assertSame('UNREGISTERED', $answer['results'][0]['error']);
    }

    public function test_nothing_is_sent_without_a_token_or_an_account()
    {
        $this->fakeGoogle();
        $this->assertSame('MissingRegistration', app(FcmService::class)->send('""', ['a' => '1'])['results'][0]['error']);

        config(['services.firebase.credentials_file' => 'json/does-not-exist.json']);
        $this->assertSame('NotConfigured', (new FcmService())->send('t', ['a' => '1'])['results'][0]['error']);
        Http::assertNothingSent();
    }

    public function test_nothing_is_sent_when_the_login_is_refused_or_google_is_unreachable()
    {
        Http::fake(['oauth2.googleapis.com/*' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->assertSame('AuthenticationFailed', app(FcmService::class)->send('t', ['a' => '1'])['results'][0]['error']);
        Http::assertSentCount(1);

        Cache::flush();
        Http::fake(function () { throw new ConnectionException('offline'); });
        $this->assertSame('AuthenticationFailed', app(FcmService::class)->send('t', ['a' => '1'])['results'][0]['error']);

        Cache::put(FcmService::TOKEN_CACHE_KEY, 'ACCESS-1', 60);
        $this->assertSame('Unavailable', app(FcmService::class)->send('t', ['a' => '1'])['results'][0]['error']);
    }

    public function test_the_application_calls_keep_their_old_answers_and_messages()
    {
        $this->fakeGoogle();
        $reservations = app(Reservations::class);

        $order = $reservations->sendOrderToRoom('"device-token"', 'poweron', 101);
        $this->assertSame(1, $order['success']);
        $this->assertTrue($reservations->sendCheckinOrder('device-token', '101'));
        $this->assertTrue($reservations->sendWebNotification('device-token', 'He"llo', 'message'));
        $this->assertSame(1, $reservations->sendFBMessage('101 Cleanup', 'New Cleanup order from room 101', 'device-token')['success']);

        $sent = [];
        Http::assertSent(function (Request $request) use (&$sent) {
          if (!$this->isOauth($request)) {
            $sent[] = $request['message'];
          }
          return true;
        });
        $this->assertSame(['room' => '101', 'title' => 'poweron'], $sent[0]['data']);
        $this->assertSame(['title' => 'checkin', 'room' => '101'], $sent[1]['data']);
        $this->assertSame(['message' => 'Hello', 'title' => 'message'], $sent[2]['data']);
        $this->assertArrayNotHasKey('data', $sent[3]);
        $this->assertSame(['title' => '101 Cleanup', 'body' => 'New Cleanup order from room 101'], $sent[3]['notification']);
    }

    public function test_no_code_calls_google_without_checking_its_certificate_or_with_the_old_api()
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($files as $file) {
          if ($file->isFile() && $file->getExtension() === 'php') {
            $code = file_get_contents($file->getPathname());
            $this->assertStringNotContainsString('CURLOPT_SSL_VERIFYPEER', $code, $file->getFilename());
            $this->assertStringNotContainsString('fcm/send', $code, $file->getFilename());
            $this->assertStringNotContainsString('firebaseServerKey', $code, $file->getFilename());
          }
        }
    }
}
