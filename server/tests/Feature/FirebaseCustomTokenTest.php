<?php

namespace Tests\Feature;

use App\Services\GoogleServiceAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The staff app signs in to Firebase with a custom token made by the server; the rules of the database (deploy/firebase.rules.json)
 * read the hotel and the department from it.
 */
class FirebaseCustomTokenTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $publicKey;
    private $file;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $config = tempnam(sys_get_temp_dir(), 'ssl');
        file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
        $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $key = openssl_pkey_new($options);
        openssl_pkey_export($key, $privateKey, null, $options);
        @unlink($config);
        $this->publicKey = openssl_pkey_get_details($key)['key'];

        $this->file = 'json/custom-token-test-'.uniqid().'.json';
        File::ensureDirectoryExists(storage_path('app/json'));
        file_put_contents(storage_path('app/'.$this->file), json_encode([
          'project_id' => 'demo-project',
          'client_email' => 'firebase-adminsdk@demo-project.iam.gserviceaccount.com',
          'private_key' => $privateKey,
          'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.firebase.credentials_file' => $this->file]);
        app()->forgetInstance(GoogleServiceAccount::class);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.$this->file));
        parent::tearDown();
    }

    private function decode(string $jwt): array
    {
        $b64 = function ($v) { return base64_decode(strtr($v, '-_', '+/')); };
        [$header, $payload, $signature] = explode('.', $jwt);
        return [
          'header' => json_decode($b64($header), true),
          'payload' => json_decode($b64($payload), true),
          'signed' => openssl_verify($header.'.'.$payload, $b64($signature), $this->publicKey, OPENSSL_ALGO_SHA256) === 1,
        ];
    }

    private function ask(string $hotel = 'alpha', ?string $token = 'RECEPTION')
    {
        return $this->postJson('/api/users/firebaseToken', $token ? ['my_token' => $token] : [], ['X-Hotel' => $hotel]);
    }

    public function test_the_logged_in_employee_gets_a_token_that_names_his_hotel_and_department()
    {
        $hotel = $this->makeHotel('alpha', ['firebase_prefix' => 'Sheraton']);
        $employee = $this->makeStaff($hotel, 'RECEPTION', 1001, 'Reception');

        $response = $this->ask()->assertOk();
        $jwt = $this->decode($response->json('token'));

        $this->assertSame('success', $response->json('result'));
        $this->assertSame('Sheraton', $response->json('hotel'));
        $this->assertSame('RS256', $jwt['header']['alg']);
        $this->assertTrue($jwt['signed'], 'signed with the key of the service account');
        $p = $jwt['payload'];
        $this->assertSame('firebase-adminsdk@demo-project.iam.gserviceaccount.com', $p['iss']);
        $this->assertSame($p['iss'], $p['sub']);
        $this->assertSame('https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit', $p['aud']);
        $this->assertSame('staff-'.$hotel->id.'-'.$employee->id, $p['uid']);
        $this->assertSame(['kind' => 'staff', 'hotel' => 'Sheraton', 'dept' => 'Reception', 'job' => '1001'], $p['claims']);
        $this->assertLessThanOrEqual(3600, $p['exp'] - $p['iat']);
        $this->assertGreaterThan(time(), $p['exp']);
    }

    public function test_two_hotels_never_get_the_same_hotel_in_the_token()
    {
        $alpha = $this->makeHotel('alpha', ['firebase_prefix' => 'Alpha']);
        $beta = $this->makeHotel('beta', ['firebase_prefix' => 'Beta']);
        $this->makeStaff($alpha, 'A-TOKEN', 1001, 'Admin');
        $this->makeStaff($beta, 'B-TOKEN', 1001, 'Cleanup');

        $a = $this->decode($this->ask('alpha', 'A-TOKEN')->json('token'))['payload'];
        $b = $this->decode($this->ask('beta', 'B-TOKEN')->json('token'))['payload'];

        $this->assertSame(['kind' => 'staff', 'hotel' => 'Alpha', 'dept' => 'Admin', 'job' => '1001'], $a['claims']);
        $this->assertSame(['kind' => 'staff', 'hotel' => 'Beta', 'dept' => 'Cleanup', 'job' => '1001'], $b['claims']);
        $this->assertNotSame($a['uid'], $b['uid']);
        // the token of a hotel is no good to ask in another one
        $this->ask('beta', 'A-TOKEN')->assertStatus(401);
    }

    public function test_only_a_logged_in_employee_can_ask()
    {
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'RECEPTION', 1001, 'Reception');

        $this->ask('alpha', null)->assertStatus(401);
        $this->ask('alpha', 'guess')->assertStatus(401);
    }

    public function test_without_a_service_account_the_answer_is_503()
    {
        $hotel = $this->makeHotel('alpha');
        $this->makeStaff($hotel, 'RECEPTION', 1001, 'Reception');
        config(['services.firebase.credentials_file' => 'json/none.json']);
        app()->forgetInstance(GoogleServiceAccount::class);

        $this->ask()->assertStatus(503)->assertJsonPath('result', 'failed');
    }

    public function test_the_rules_file_denies_everything_but_what_belongs_to_the_hotel_of_the_token()
    {
        $rules = json_decode(file_get_contents(base_path('deploy/firebase.rules.json')), true)['rules'];

        $this->assertFalse($rules['.read']);
        $this->assertFalse($rules['.write']);
        $hotel = $rules['$hotel'];
        $this->assertSame([], array_values(array_intersect(['.read', '.write'], array_keys($hotel))), 'nothing is open for the whole node of a hotel');

        // every rule of every node asks for the hotel in the token, and for the kind of user
        $walk = function (array $node, string $path) use (&$walk, &$count) {
          foreach ($node as $key => $value) {
            if (in_array($key, ['.read', '.write'], true)) {
              $this->assertIsString($value, $path.' '.$key);
              $this->assertStringContainsString("auth.token.hotel === \$hotel", $value, $path.' '.$key);
              // a rule is for the staff of the hotel or for a guest of it; a guest rule stops at the time in his token and names his rooms
              if (strpos($value, "auth.token.kind === 'guest'") !== false) {
                $this->assertStringContainsString('now < auth.token.until', $value, $path.' '.$key);
                $this->assertStringContainsString('auth.token.rooms[', $value, $path.' '.$key);
              } elseif (strpos($value, "auth.token.kind === 'staff'") === false) {
                // a rule of a control device only: it stops at the time in its token too
                $this->assertStringContainsString("auth.token.kind === 'device'", $value, $path.' '.$key);
                $this->assertStringContainsString('now < auth.token.until', $value, $path.' '.$key);
              }
              $count++;
            } elseif (is_array($value)) {
              $walk($value, $path.'/'.$key);
            }
          }
        };
        $count = 0;
        $walk($hotel, '$hotel');
        $this->assertGreaterThan(8, $count);

        // the things only reception and the administrators may write
        foreach (['Devices', 'MoodsManagement', 'CardIssuers'] as $node) {
          $this->assertStringContainsString("auth.token.dept === 'Reception'", $hotel[$node]['.write'], $node);
        }
        // the server alone writes these (no .write at all)
        $this->assertArrayNotHasKey('.write', $hotel['ServiceUsers']);
        // the settings are mirrored into the database by the control device of the hotel only
        $this->assertStringContainsString("auth.token.kind === 'device'", $hotel['ProjectVariables']['.write']);
        $this->assertStringNotContainsString("'guest'", $hotel['ProjectVariables']['.write']);
        $this->assertStringNotContainsString("'staff'", $hotel['ProjectVariables']['.write']);
        // these are written only by a control device or by the staff who programs the devices (Admin/Installer), never by guests or other departments
        foreach (['DevicesData', 'Moods'] as $node) {
          $this->assertStringContainsString("auth.token.dept === 'Installer'", $hotel[$node]['.write'], $node);
          $this->assertStringNotContainsString("'guest'", $hotel[$node]['.write'], $node);
        }
        $this->assertStringContainsString("auth.token.kind === 'device'", $hotel['DevicesData']['.write']);
        $this->assertArrayNotHasKey('.write', $hotel['ServerDevices']);
        // a field of a room that has a node of its own in the rules is no longer covered by the rule of the wildcard ($field): a guest can read the buttons of his room only
        // when that node says so (it was forgotten once: the guest app got permission_denied on Rooms/.../Buttons)
        $room = $hotel['Rooms']['$building']['$floor']['$room'];
        $this->assertStringContainsString('Buttons', $room['$field']['.read']);
        $this->assertStringContainsString("auth.token.kind === 'guest'", $room['Buttons']['.read']);
        $this->assertStringContainsString('auth.token.rooms[$room] === true', $room['Buttons']['.read']);
        $this->assertStringContainsString("auth.token.dept === 'Installer'", $room['Buttons']['.write']);
        $this->assertStringNotContainsString("'guest'", $room['Buttons']['.write']);
        // the reception gives a command to a control device only in its own command node
        $this->assertStringContainsString("auth.token.dept === 'Reception'", $hotel['ServerDevices']['$name']['command']['.write']);
        $this->assertStringNotContainsString("'guest'", $hotel['ServerDevices']['$name']['command']['.write']);
        // the monitoring of the devices: the reception sets it, the control device reads it and writes the events it was asked for; guests see nothing
        $this->assertStringContainsString("auth.token.dept === 'Reception'", $hotel['Monitoring']['.write']);
        $this->assertStringNotContainsString("'device'", $hotel['Monitoring']['.write']);
        $this->assertStringContainsString("auth.token.kind === 'device'", $hotel['Monitoring']['.read']);
        $this->assertStringContainsString("auth.token.kind === 'device'", $hotel['EventLog']['.write']);
        $this->assertStringNotContainsString("'device'", $hotel['EventLog']['.read']);
        $this->assertSame(['time'], $hotel['EventLog']['.indexOn']);
        foreach (['Monitoring', 'EventLog'] as $node) {
          foreach (['.read', '.write'] as $kind) {
            $this->assertStringNotContainsString("'guest'", $hotel[$node][$kind], $node.' '.$kind);
          }
        }
        // the secret ones are not for every department
        foreach (['ServiceUsers', 'ServerDevices', 'CardIssuers'] as $node) {
          $this->assertStringContainsString("auth.token.dept === 'Reception'", $hotel[$node]['.read'], $node);
        }
    }
}
