<?php

namespace Tests\Feature;

use App\Models\Serverdevice;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * A control device pairs once with the enrollment secret of its hotel, then renews its own tokens
 * (the same as a room tablet, see RoomPairingTest).
 */
class DevicePairingTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $device;
    private $room;
    private $secret;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.device' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->makeHotel('beta');
        $this->secret = $this->hotel->newEnrollmentSecret();
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->makeStaff($this->hotel, 'ADMIN-TOKEN', 1001, 'Admin');
        $this->device = Tenant::runAs($this->hotel, function () {
          $device = new Serverdevice();
          $device->name = 'First';
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return $device;
        });
    }

    private function send(string $route, array $data, string $hotel = 'alpha')
    {
        return $this->postJson('/api/roomsManagement/'.$route, $data, ['X-Hotel' => $hotel]);
    }

    private function pair(?string $secret = null)
    {
        return $this->send('pairControlDevice', ['device_id' => $this->device->id, 'enrollment_secret' => $secret ?? $this->secret]);
    }

    private function order(string $token)
    {
        return $this->postJson('/api/reservations/addCleanupOrderControlDevice1', ['room_id' => $this->room->id, 'my_token' => $token], ['X-Hotel' => 'alpha']);
    }

    private function refresh(string $refreshToken, string $hotel = 'alpha')
    {
        return $this->send('refreshControlDeviceToken', ['device_id' => $this->device->id, 'refresh_token' => $refreshToken], $hotel);
    }

    public function test_a_device_pairs_with_the_secret_and_works_with_the_token_it_gets()
    {
        $this->pair('guess')->assertStatus(403);
        $this->send('pairControlDevice', ['device_id' => $this->device->id, 'enrollment_secret' => $this->secret], 'beta')->assertStatus(403);
        $this->assertNull($this->device->fresh()->paired_at);

        $response = $this->pair()->assertOk();
        $this->assertNotNull($this->device->fresh()->paired_at);
        $this->assertNotEmpty($response->json('refresh_token'));
        $this->assertSame($response->json('token'), $response->json('device_token'));

        $this->order($response->json('token'))->assertOk();
        // the refresh token is not for the work
        $this->order($response->json('refresh_token'))->assertStatus(401);
    }

    public function test_a_device_that_is_paired_is_not_paired_again_until_reception_unpairs_it()
    {
        $first = $this->pair()->assertOk();
        $this->pair()->assertStatus(409);
        $this->order($first->json('token'))->assertOk();

        $this->send('unpairControlDevice', ['device_id' => $this->device->id, 'my_token' => $first->json('token')])->assertStatus(401);
        $this->send('unpairControlDevice', ['device_id' => $this->device->id, 'my_token' => 'ADMIN-TOKEN'])->assertOk();

        $this->order($first->json('token'))->assertStatus(401);
        $this->pair()->assertOk();
    }

    public function test_the_device_renews_its_tokens_and_a_copied_refresh_token_ends_them()
    {
        $first = $this->pair()->assertOk();
        $second = $this->refresh($first->json('refresh_token'))->assertOk();

        $this->order($first->json('token'))->assertStatus(401);
        $this->order($second->json('token'))->assertOk();
        $this->refresh('guess')->assertStatus(401);
        $this->refresh($first->json('token'))->assertStatus(401);
        $this->refresh($first->json('refresh_token'), 'beta')->assertStatus(401);

        $this->travel(config('tokens.refresh_grace_minutes') + 1)->minutes();
        $this->refresh($first->json('refresh_token'))->assertStatus(401);
        $this->order($second->json('token'))->assertStatus(401);
        $this->assertNull($this->device->fresh()->paired_at);
    }

    public function test_the_device_works_for_days_and_renews_before_that_without_anybody()
    {
        $first = $this->pair()->assertOk();
        $this->travel(config('tokens.device_access_days') * 24 + 1)->hours();
        $this->order($first->json('token'))->assertStatus(401);

        $renewed = $this->refresh($first->json('refresh_token'))->assertOk();
        $this->order($renewed->json('token'))->assertOk();
    }

    public function test_a_device_can_not_renew_with_the_refresh_token_of_another_device()
    {
        $other = Tenant::runAs($this->hotel, function () {
          $device = new Serverdevice();
          $device->name = 'Second';
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return $device;
        });
        $first = $this->pair()->assertOk();

        $this->send('refreshControlDeviceToken', ['device_id' => $other->id, 'refresh_token' => $first->json('refresh_token')])->assertStatus(403);
    }
}
