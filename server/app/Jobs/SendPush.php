<?php

namespace App\Jobs;

use App\Exceptions\TransientFailure;
use App\Jobs\Concerns\RunsForHotel;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * One push notification to one device. A device that is gone (UNREGISTERED) is not tried again,
 * Firebase being unreachable or busy is.
 */
class SendPush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $token;
    public $data;
    public $notification;

    public function __construct(string $token, array $data = [], ?array $notification = null)
    {
        $this->token = $token;
        $this->data = $data;
        $this->notification = $notification;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        $answer = app(FcmService::class)->send($this->token, $this->data, $this->notification);
        if (FcmService::isTransient($answer)) {
          throw new TransientFailure('Push not delivered: '.$answer['results'][0]['error']);
        }
    }
}
