<?php

namespace App\Jobs;

use App\Exceptions\TransientFailure;
use App\Jobs\Concerns\RunsForHotel;
use App\Models\Room;
use App\Services\FcmService;
use App\Services\RoomFirebase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Tells the tablet of a room that a guest checked in.
 */
class RoomCheckin implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $roomId;

    public function __construct(int $roomId)
    {
        $this->roomId = $roomId;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        $room = Room::find($this->roomId);
        if ($room === null) {
          return;
        }
        $token = app(RoomFirebase::class)->token($room);
        if ($token === '') {
          return;
        }
        $answer = app(FcmService::class)->send($token, ['title' => 'checkin', 'room' => $room->RoomNumber]);
        if (FcmService::isTransient($answer)) {
          throw new TransientFailure('Check in push not delivered: '.$answer['results'][0]['error']);
        }
    }
}
