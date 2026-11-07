<?php

namespace Tests\Feature;

use App\Jobs\SendGuestSms;
use App\Models\Hotel;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * A job made inside a database transaction waits for the commit. This test does not use RefreshDatabase on
 * purpose (its transaction around each test is never committed), so it cleans up what it made.
 */
class QueueAfterCommitTest extends TestCase
{
    private $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'database']);
        DB::table('jobs')->delete();
        $this->hotel = Hotel::create(['name' => 'Commit', 'slug' => 'commit-test', 'firebase_prefix' => 'commitTest', 'active' => true]);
    }

    protected function tearDown(): void
    {
        DB::table('jobs')->delete();
        Hotel::where('slug', 'commit-test')->delete();
        parent::tearDown();
    }

    public function test_the_job_is_queued_only_when_the_transaction_commits()
    {
        DB::beginTransaction();
        Tenant::runAs($this->hotel, fn () => SendGuestSms::dispatch('0500000001', '111111')->afterCommit());
        $this->assertSame(0, DB::table('jobs')->count(), 'nothing is queued before the commit');
        DB::commit();

        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_the_job_is_never_queued_when_the_transaction_is_rolled_back()
    {
        DB::beginTransaction();
        Tenant::runAs($this->hotel, fn () => SendGuestSms::dispatch('0500000001', '222222')->afterCommit());
        DB::rollBack();

        $this->assertSame(0, DB::table('jobs')->count());
    }
}
