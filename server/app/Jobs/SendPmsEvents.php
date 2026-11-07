<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForHotel;
use App\Services\Pms\PmsCharges;
use App\Services\Pms\PmsSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends what waits in the outbox of the hotel to its PMS. It can be repeated safely: it sends only what is due.
 */
class SendPmsEvents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public function __construct()
    {
        $this->rememberHotel();
    }

    protected function run(): void
    {
        app(PmsSender::class)->deliver();
        app(PmsCharges::class)->deliver();
    }
}
