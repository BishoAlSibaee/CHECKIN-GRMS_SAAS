<?php

namespace Tests\Feature;

use App\Jobs\SendPush;
use App\Services\ControllerWatch;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesHotels;
use Tests\TestCase;

/** The installers are pushed when a control device stops or is in trouble for long enough, and when it is back. */
class ControllerWatchTest extends TestCase
{
    use RefreshDatabase, MakesHotels;

    private $hotel;
    private $device;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.firebase.database_url' => 'https://test-database.firebaseio.com', 'services.firebase.credentials_file' => null]);
        Cache::flush();
        Queue::fake();
        Carbon::setTestNow(Carbon::parse('2026-10-28 12:00:00'));
        $this->hotel = $this->makeHotel('alpha');
        $this->device = ['id' => 4, 'name' => 'Second', 'status' => 1, 'working' => $this->now(), 'listenersWorking' => 1];
        $staff = [
          '7001' => ['name' => 'Installer', 'jobNumber' => 7001, 'mobile' => 1, 'department' => 'Installer', 'token' => 'fcm-installer', 'control' => 'all', 'logedin' => 1],
          '7002' => ['name' => 'Maid', 'jobNumber' => 7002, 'mobile' => 1, 'department' => 'Cleanup', 'token' => 'fcm-maid', 'control' => 'all', 'logedin' => 1],
        ];
        Http::fake(function ($request) use ($staff) {
          if (strpos($request->url(), '/ServerDevices.json') !== false) {
            return Http::response(['Second' => $this->device]);
          }
          return Http::response($staff);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function now(): int
    {
        return Carbon::now()->getTimestamp() * 1000;
    }

    private function advance(int $minutes): void
    {
        Carbon::setTestNow(Carbon::now()->addMinutes($minutes));
    }

    private function check(): int
    {
        return app(ControllerWatch::class)->check($this->hotel);
    }

    public function test_a_healthy_device_is_not_reported()
    {
        $this->assertSame(0, $this->check());
        $this->advance(3);
        $this->device['working'] = $this->now();
        $this->assertSame(0, $this->check());
        Queue::assertNotPushed(SendPush::class);
    }

    public function test_a_stopped_device_is_pushed_to_the_installers_only_once_then_again_after_an_hour_and_when_it_is_back()
    {
        $this->advance(6);
        $this->assertSame(1, $this->check());
        Queue::assertPushed(SendPush::class, 1);
        Queue::assertPushed(SendPush::class, fn ($job) => $job->token === 'fcm-installer' && strpos($job->notification['body'], 'sent no signal') !== false);
        Queue::assertNotPushed(SendPush::class, fn ($job) => $job->token === 'fcm-maid');

        // the same trouble is not pushed every minute
        $this->advance(1);
        $this->assertSame(0, $this->check());
        // but it is remembered after an hour
        $this->advance(60);
        $this->assertSame(1, $this->check());

        // the heartbeat is back: the installers are told that it is normal
        $this->device['working'] = $this->now();
        $this->assertSame(1, $this->check());
        Queue::assertPushed(SendPush::class, fn ($job) => ($job->notification['body'] ?? '') === 'Back to normal');
        $this->advance(1);
        $this->device['working'] = $this->now();
        $this->assertSame(0, $this->check());
    }

    public function test_a_problem_of_the_start_is_pushed_only_when_it_lasts_ten_minutes()
    {
        $this->device['lastError'] = ['message' => 'the smart home account is not set up', 'time' => $this->now(), 'attempt' => 3];
        $this->assertSame(0, $this->check());
        $this->advance(5);
        $this->device['working'] = $this->now();
        $this->assertSame(0, $this->check());
        $this->advance(6);
        $this->device['working'] = $this->now();
        $this->assertSame(1, $this->check());
        Queue::assertPushed(SendPush::class, fn ($job) => strpos($job->notification['body'], 'the smart home account is not set up') !== false);
    }

    public function test_devices_that_are_not_connected_are_pushed_after_fifteen_minutes_and_a_switched_off_device_is_ignored()
    {
        $this->device['listenersWorking'] = 0;
        $this->assertSame(0, $this->check());
        $this->advance(16);
        $this->device['working'] = $this->now();
        $this->assertSame(1, $this->check());

        Queue::fake();
        $this->device['status'] = 0;
        $this->device['working'] = 0;
        $this->advance(120);
        $this->assertSame(0, $this->check());
    }
}
