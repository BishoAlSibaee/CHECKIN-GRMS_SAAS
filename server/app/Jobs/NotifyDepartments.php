<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForHotel;
use App\Services\ServiceNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Tells the staff of some departments something that is not an order of a room (a guest that was moved, a reservation that could not be activated).
 */
class NotifyDepartments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $departments;
    public $title;
    public $body;

    public function __construct(array $departments, string $title, string $body)
    {
        $this->departments = $departments;
        $this->title = $title;
        $this->body = $body;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        app(ServiceNotifier::class)->announce($this->departments, $this->title, $this->body);
    }
}
