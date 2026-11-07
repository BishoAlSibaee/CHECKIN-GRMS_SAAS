<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/**
 * A room tablet pairs once with the enrollment secret of its hotel, then renews its own tokens.
 */
class RoomPairingTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $other;
    private $room;
    private $secret;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        config(['tokens.modes.room' => 'enforce']);
        $this->hotel = $this->makeHotel('alpha');
        $this->other = $this->makeHotel('beta');
        $this->secret = $this->hotel->newEnrollmentSecret();
        $this->room = $this->makeRoom($this->hotel, 101);
        $this->makeStaff($this->hotel, 'ADMIN-TOKEN', 1001, 'Admin');
    }

    private function send(string $route, array $data, string $hotel = 'alpha', array $headers = [])
    {
        return $this->postJson('/api/roomsManagement/'.$route, $data, array_merge(['X-Hotel' => $hotel], $headers));
    }

    private function pair(?int $roomId = null, ?string $secret = null)
    {
        return $this->send('pairRoom', ['room_id' => $roomId ?? $this->room->id, 'enrollment_secret' => $secret ?? $this->secret]);
    }

    private function logout(string $token)
    {
        return $this->send('logoutRoom', ['room_id' => $this->room->id, 'my_token' => $token]);
    }

    private function refresh(string $refreshToken, ?int $roomId = null, string $hotel = 'alpha')
    {
        return $this->send('refreshRoomToken', ['room_id' => $roomId ?? $this->room->id, 'refresh_token' => $refreshToken], $hotel);
    }

    public function test_the_secret_is_kept_hashed_and_a_new_one_replaces_the_old()
    {
        $this->assertNotSame($this->secret, $this->hotel->fresh()->enrollment_hash);
        $this->assertTrue($this->hotel->fresh()->checkEnrollmentSecret($this->secret));
        $this->assertFalse($this->hotel->fresh()->checkEnrollmentSecret('nope'));
        $this->assertFalse($this->hotel->fresh()->checkEnrollmentSecret(''));
        $this->assertFalse($this->other->fresh()->checkEnrollmentSecret($this->secret));
        $this->assertArrayNotHasKey('enrollment_hash', $this->hotel->fresh()->toArray());

        $new = $this->hotel->fresh()->newEnrollmentSecret();
        $this->assertFalse($this->hotel->fresh()->checkEnrollmentSecret($this->secret));
        $this->assertTrue($this->hotel->fresh()->checkEnrollmentSecret($new));
    }

    public function test_a_tablet_pairs_with_the_secret_and_works_with_the_tokens_it_gets()
    {
        $response = $this->pair()->assertOk();
        $this->assertNotEmpty($response->json('token'));
        $this->assertNotEmpty($response->json('refresh_token'));
        $this->assertNotNull($this->room->fresh()->paired_at);

        $this->logout($response->json('token'))->assertOk();
        // the refresh token is no good for the work itself
        $this->logout($response->json('refresh_token'))->assertStatus(401);
    }

    public function test_a_wrong_secret_or_a_secret_of_another_hotel_pairs_nothing()
    {
        $this->pair(null, 'guess')->assertStatus(403);
        $this->send('pairRoom', ['room_id' => $this->room->id])->assertStatus(422);
        $this->send('pairRoom', ['room_id' => $this->room->id, 'enrollment_secret' => $this->secret], 'beta')->assertStatus(403);
        $this->pair(999999)->assertStatus(403);
        $this->assertNull($this->room->fresh()->paired_at);
        $this->assertSame(0, $this->room->tokens()->count());
    }

    public function test_a_room_that_is_paired_can_not_be_paired_again_until_reception_unpairs_it()
    {
        $first = $this->pair()->assertOk();
        $this->pair()->assertStatus(409);
        // the working tablet is not touched by the refused try
        $this->logout($first->json('token'))->assertOk();
        $first = $this->send('issueRoomToken', ['room_id' => $this->room->id, 'my_token' => 'ADMIN-TOKEN'])->assertOk();

        $this->send('unpairRoom', ['room_id' => $this->room->id])->assertStatus(401);
        $this->send('unpairRoom', ['room_id' => $this->room->id, 'my_token' => $first->json('token')])->assertStatus(401);
        $this->send('unpairRoom', ['room_id' => $this->room->id, 'my_token' => 'ADMIN-TOKEN'])->assertOk();

        $this->logout($first->json('token'))->assertStatus(401);
        $this->pair()->assertOk();
    }

    public function test_the_refresh_token_gives_a_new_pair_and_the_old_ones_stop_working()
    {
        $first = $this->pair()->assertOk();
        $second = $this->refresh($first->json('refresh_token'))->assertOk();

        $this->assertNotSame($first->json('token'), $second->json('token'));
        $this->assertNotSame($first->json('refresh_token'), $second->json('refresh_token'));
        // the old access token is gone at once, the new one works
        $this->logout($first->json('token'))->assertStatus(401);
        $this->logout($second->json('token'))->assertOk();

        // the answer was lost: the same refresh token works again within the grace time and the chain goes on
        $again = $this->refresh($first->json('refresh_token'))->assertOk();
        $this->logout($second->json('token'))->assertStatus(401);
        $this->logout($again->json('token'))->assertOk();
        $this->refresh($again->json('refresh_token'))->assertOk();
    }

    public function test_a_refresh_token_used_after_the_grace_time_ends_every_token_of_the_room()
    {
        $first = $this->pair()->assertOk();
        $second = $this->refresh($first->json('refresh_token'))->assertOk();

        $this->travel(config('tokens.refresh_grace_minutes') + 1)->minutes();

        // somebody uses the old refresh token: refused, and the good tablet is logged out too, reception pairs it again
        $this->refresh($first->json('refresh_token'))->assertStatus(401);
        $this->refresh($second->json('refresh_token'))->assertStatus(401);
        $this->logout($second->json('token'))->assertStatus(401);
        $this->assertNull($this->room->fresh()->paired_at);
        $this->pair()->assertOk();
    }

    public function test_the_refresh_asks_for_the_right_token_room_and_hotel()
    {
        $other = $this->makeRoom($this->hotel, 102);
        $first = $this->pair()->assertOk();
        $access = $first->json('token');
        $refresh = $first->json('refresh_token');

        $this->send('refreshRoomToken', ['room_id' => $this->room->id])->assertStatus(401);
        $this->refresh('guess')->assertStatus(401);
        // the working token is not a refresh token, a staff token is not either
        $this->refresh($access)->assertStatus(401);
        $this->refresh('ADMIN-TOKEN')->assertStatus(401);
        // another room, another hotel
        $this->refresh($refresh, $other->id)->assertStatus(403);
        $this->refresh($refresh, null, 'beta')->assertStatus(401);
        // as a Bearer token as well
        $this->send('refreshRoomToken', ['room_id' => $this->room->id], 'alpha', ['Authorization' => 'Bearer '.$refresh])->assertOk();
    }

    public function test_the_access_token_ends_after_its_days_and_the_refresh_token_after_its_own()
    {
        $first = $this->pair()->assertOk();
        $this->travel(config('tokens.room_access_days') * 24 + 1)->hours();
        $this->logout($first->json('token'))->assertStatus(401);

        // the tablet renews and carries on
        $renewed = $this->refresh($first->json('refresh_token'))->assertOk();
        $this->logout($renewed->json('token'))->assertOk();

        // a tablet that stayed off longer than the refresh token lives has to be paired again
        $this->travel(config('tokens.room_refresh_days') + 1)->days();
        $this->refresh($renewed->json('refresh_token'))->assertStatus(401);
    }

    public function test_the_hotel_commands()
    {
        $this->artisan('hotel:enrollment', ['hotel' => 'alpha'])->assertExitCode(0);
        $this->assertFalse($this->hotel->fresh()->checkEnrollmentSecret($this->secret));
        $this->artisan('hotel:enrollment', ['hotel' => 'nobody'])->assertExitCode(1);

        $this->artisan('room:token', ['hotel' => 'alpha', 'room' => '101'])->assertExitCode(0);
        $this->assertNotNull($this->room->fresh()->paired_at);
        $this->assertSame(2, $this->room->tokens()->count());
    }
}
