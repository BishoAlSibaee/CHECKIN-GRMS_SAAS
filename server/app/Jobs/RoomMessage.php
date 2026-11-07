<?php

namespace App\Jobs;

use App\Exceptions\TransientFailure;
use App\Jobs\Concerns\RunsForHotel;
use App\Models\Booking;
use App\Models\Room;
use App\Services\FcmService;
use App\Services\RoomFirebase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * The welcome message of a reservation on the tablet of the room
 * (a push to the token the tablet saved in Firebase).
 */
class RoomMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $roomId;
    public $bookingId;
    public $title;

    public function __construct(int $roomId, int $bookingId, string $title)
    {
        $this->roomId = $roomId;
        $this->bookingId = $bookingId;
        $this->title = $title;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        $room = Room::find($this->roomId);
        $booking = Booking::find($this->bookingId);
        if ($room === null || $booking === null) {
          return;
        }
        $token = app(RoomFirebase::class)->token($room);
        if ($token === '') {
          return; // no tablet has registered itself in this room
        }
        // the same text is kept in the database, *G stands for the name of the guest
        $message = str_replace(' *G ', ' '.$booking->ClientFirstName.' '.$booking->ClientLastName.' ', (string) $room->WelcomeMessage);
        $message = str_replace('"', '', $message);

        $answer = app(FcmService::class)->send($token, ['message' => $message, 'title' => $this->title]);
        if (FcmService::isTransient($answer)) {
          throw new TransientFailure('Push to the room not delivered: '.$answer['results'][0]['error']);
        }
    }
}
