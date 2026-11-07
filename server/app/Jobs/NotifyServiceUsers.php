<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForHotel;
use App\Models\Room;
use App\Services\ServiceNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Tells the staff of a department that a room asked for a service (or cancelled it). It reads the staff list
 * from Firebase and makes one SendPush job for each phone, so a phone that fails is tried again alone.
 */
class NotifyServiceUsers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $order;
    public $roomId;
    public $cancelled;

    public function __construct(string $order, int $roomId, bool $cancelled = false)
    {
        $this->order = $order;
        $this->roomId = $roomId;
        $this->cancelled = $cancelled;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        $room = Room::find($this->roomId);
        if ($room === null) {
          return;
        }
        app(ServiceNotifier::class)->notify($this->order, $room, $this->cancelled);
    }
}
