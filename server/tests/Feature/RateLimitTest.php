<?php

namespace Tests\Feature;

use App\Services\TokenService;
use App\Models\Serverdevice;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * The devices of a hotel share one public address: the limit of requests is counted by token, not by address.
 */
class RateLimitTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $room;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.device' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->room = $this->makeRoom($this->hotel, 101);
    }

    private function deviceToken(string $name): string
    {
        return Tenant::runAs($this->hotel, function () use ($name) {
          $device = new Serverdevice();
          $device->name = $name;
          $device->roomsIds = 'all';
          $device->status = 1;
          $device->token = '';
          $device->save();
          return app(TokenService::class)->issueDeviceToken($device)['token'];
        });
    }

    private function order(string $token = null)
    {
        return $this->postJson('/api/reservations/addCleanupOrderControlDevice1', ['room_id' => $this->room->id] + ($token ? ['my_token' => $token] : []), ['X-Hotel' => 'alpha']);
    }

    public function test_a_device_can_send_far_more_than_sixty_requests_a_minute()
    {
        $token = $this->deviceToken('First');

        for ($i = 0; $i < 100; $i++) {
          $this->assertNotSame(429, $this->order($token)->status(), 'request '.$i);
        }
    }

    public function test_every_token_has_its_own_allowance()
    {
        config(['tokens.limits.per_token' => 5]);
        $first = $this->deviceToken('First');
        $second = $this->deviceToken('Second');

        for ($i = 0; $i < 5; $i++) {
          $this->assertNotSame(429, $this->order($first)->status());
        }
        $this->order($first)->assertStatus(429);
        // another device of the same hotel (same address) is not stopped by it
        $this->assertNotSame(429, $this->order($second)->status());
    }

    public function test_a_caller_without_a_token_is_counted_by_its_address()
    {
        config(['tokens.limits.per_address' => 3]);

        for ($i = 0; $i < 3; $i++) {
          $this->order()->assertStatus(401);
        }
        $this->order()->assertStatus(429);
    }

    public function test_wrong_tokens_do_not_buy_a_new_allowance_each()
    {
        config(['tokens.limits.failures_per_minute' => 5]);

        for ($i = 0; $i < 5; $i++) {
          $this->order('guess-'.$i)->assertStatus(401);
        }
        $this->order('guess-new')->assertStatus(429);
        // a good token is not refused, so it is not stopped
        $this->assertNotSame(429, $this->order($this->deviceToken('First'))->status());

        $this->travel(2)->minutes();
        $this->order('guess-later')->assertStatus(401);
    }
}
