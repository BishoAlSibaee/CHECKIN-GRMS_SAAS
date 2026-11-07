<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForHotel;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * The SMS with the password of a reservation, sent with the SMS account of the hotel.
 * The password is in the job, so the job is stored encrypted.
 */
class SendGuestSms implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $mobile;
    public $password;

    public function __construct(string $mobile, string $password)
    {
        $this->mobile = $mobile;
        $this->password = $password;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        app(SmsService::class)->sendPasswordOrFail($this->mobile, $this->password);
    }
}
