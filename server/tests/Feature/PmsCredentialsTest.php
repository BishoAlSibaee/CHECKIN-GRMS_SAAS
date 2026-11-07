<?php

namespace Tests\Feature;

use App\Models\PmsCredential;
use App\Services\PmsSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The credentials of the link with a PMS and the signature of its messages (docs/pms-contract.md, section 2).
 */
class PmsCredentialsTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $alpha;
    private $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alpha = $this->makeHotel('alpha');
        $this->beta = $this->makeHotel('beta');
    }

    // [credential, secret] of the direction the PMS uses to sign
    private function credentials($hotel): array
    {
        return PmsCredential::issue($hotel, 'in');
    }

    private function signed(string $path, string $keyId, string $secret, ?int $timestamp = null, string $body = '', array $extraHeaders = [])
    {
        $headers = PmsSignature::headers($keyId, $secret, $body, $timestamp);
        $server = [];
        foreach (array_merge($headers, $extraHeaders) as $name => $value) {
          $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        return $this->call('GET', '/api/pms/v1/'.$path, [], [], [], $server, $body);
    }

    public function test_a_signed_message_is_accepted_and_the_hotel_is_the_one_of_the_credential()
    {
        [$credential, $secret] = $this->credentials($this->alpha);

        // the header X-Hotel says beta: the credential decides
        $this->signed('ping', $credential->key_id, $secret, null, '', ['X-Hotel' => 'beta'])->assertOk()->assertJsonPath('status', 'ok')->assertJsonPath('hotel.slug', 'alpha');
        $this->assertNotNull($credential->fresh()->last_used_at);
    }

    public function test_a_wrong_secret_an_unknown_key_a_missing_signature_and_an_old_message_are_refused_the_same_way()
    {
        [$credential, $secret] = $this->credentials($this->alpha);

        $this->signed('ping', $credential->key_id, 'not-the-secret')->assertStatus(401)->assertJsonPath('reason', 'invalid_signature');
        $this->signed('ping', 'no-such-key', $secret)->assertStatus(401)->assertJsonPath('reason', 'invalid_signature');
        $this->signed('ping', $credential->key_id, $secret, time() - 301)->assertStatus(401);
        $this->signed('ping', $credential->key_id, $secret, time() + 301)->assertStatus(401);
        $this->call('GET', '/api/pms/v1/ping')->assertStatus(401);
        $this->signed('ping', $credential->key_id, $secret, time() - 100)->assertOk();   // inside the 5 minutes
    }

    public function test_a_message_that_was_changed_after_it_was_signed_is_refused()
    {
        [$credential, $secret] = $this->credentials($this->alpha);
        $headers = PmsSignature::headers($credential->key_id, $secret, '{"events":[]}');
        $server = [];
        foreach ($headers as $name => $value) {
          $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }
        $this->call('GET', '/api/pms/v1/ping', [], [], [], $server, '{"events":[{"id":"x"}]}')->assertStatus(401);
        $this->call('GET', '/api/pms/v1/ping', [], [], [], $server, '{"events":[]}')->assertOk();
    }

    public function test_the_credential_of_a_hotel_does_not_open_the_credential_of_another_and_the_other_direction_is_not_for_incoming_messages()
    {
        [$a, $secretA] = $this->credentials($this->alpha);
        [$b] = $this->credentials($this->beta);
        // the secret of alpha under the key id of beta
        $this->signed('ping', $b->key_id, $secretA)->assertStatus(401);

        // a credential "out" (GRMS signs) can not be used by a PMS to call GRMS
        [$out, $outSecret] = PmsCredential::issue($this->alpha, 'out');
        $this->signed('ping', $out->key_id, $outSecret)->assertStatus(401);
    }

    public function test_the_secret_is_kept_encrypted_and_shown_only_when_it_is_made()
    {
        [$credential, $secret] = $this->credentials($this->alpha);

        $this->assertNotSame($secret, DB::table('pms_credentials')->where('id', $credential->id)->value('secret'));
        $this->assertStringNotContainsString($secret, DB::table('pms_credentials')->where('id', $credential->id)->value('secret'));
        $this->assertSame($secret, PmsCredential::find($credential->id)->secret);
        $this->assertArrayNotHasKey('secret', PmsCredential::find($credential->id)->toArray());
    }

    public function test_a_new_credential_replaces_the_old_one_and_a_revoked_one_stops_at_once()
    {
        [$old, $oldSecret] = $this->credentials($this->alpha);
        $this->signed('ping', $old->key_id, $oldSecret)->assertOk();

        [$new, $newSecret] = $this->credentials($this->alpha);
        $this->signed('ping', $old->key_id, $oldSecret)->assertStatus(401);
        $this->signed('ping', $new->key_id, $newSecret)->assertOk();
        $this->assertSame(1, PmsCredential::where('hotel_id', $this->alpha->id)->where('direction', 'in')->count());

        $new->update(['active' => false]);
        $this->signed('ping', $new->key_id, $newSecret)->assertStatus(401);
    }

    public function test_a_hotel_that_is_not_active_is_refused()
    {
        [$credential, $secret] = $this->credentials($this->alpha);
        DB::table('hotels')->where('id', $this->alpha->id)->update(['active' => 0]);
        \Illuminate\Support\Facades\Cache::flush();

        $this->signed('ping', $credential->key_id, $secret)->assertStatus(403);
    }

    public function test_the_command_makes_rotates_and_revokes_the_credentials_of_a_hotel()
    {
        $this->assertSame(0, Artisan::call('pms:credentials', ['hotel' => 'alpha']));
        $output = Artisan::output();
        $this->assertSame(2, PmsCredential::where('hotel_id', $this->alpha->id)->count());
        $this->assertSame(0, PmsCredential::where('hotel_id', $this->beta->id)->count());
        preg_match('/IN .*?key id: (\S+)\s+secret: (\S+)/s', $output, $m);
        $this->signed('ping', $m[1], $m[2])->assertOk();

        // listing does not show a secret
        Artisan::call('pms:credentials', ['hotel' => 'alpha']);
        $this->assertStringNotContainsString($m[2], Artisan::output());

        Artisan::call('pms:credentials', ['hotel' => 'alpha', '--rotate' => true]);
        $this->signed('ping', $m[1], $m[2])->assertStatus(401);

        Artisan::call('pms:credentials', ['hotel' => 'alpha', '--revoke' => true]);
        $this->assertSame(0, PmsCredential::where('hotel_id', $this->alpha->id)->where('active', true)->count());
        $this->assertSame(1, Artisan::call('pms:credentials', ['hotel' => 'nobody']));
    }
}
