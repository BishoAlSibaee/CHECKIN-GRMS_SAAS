<?php

namespace App\Jobs\Concerns;

use App\Models\Hotel;
use App\Support\Tenant;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A job runs later, in a worker that knows nothing about the request that made it. It keeps the id of the
 * hotel and works as that hotel (the account of the hotel, the node of the hotel in Firebase).
 * Each job does one thing that can be repeated safely, and says what in run().
 */
trait RunsForHotel
{
    public $hotelId;

    // three tries, with a wait that grows between them (seconds)
    public $tries = 3;

    // longer than the calls inside it (15 s each) and shorter than retry_after of the queue (90 s)
    public $timeout = 60;

    public function backoff()
    {
        return [10, 60, 300];
    }

    abstract protected function run(): void;

    // called by the constructor of the job
    protected function rememberHotel(): void
    {
        $this->hotelId = Tenant::id();
    }

    public function handle()
    {
        $hotel = $this->hotelId ? Hotel::find($this->hotelId) : null;
        if ($this->hotelId && $hotel === null) {
          return; // the hotel was deleted in the meantime
        }
        Tenant::runAs($hotel, function () {
          $this->run();
        });
    }

    public function failed(Throwable $e)
    {
        Log::error(static::class.' gave up for hotel '.$this->hotelId.': '.$e->getMessage());
    }
}
