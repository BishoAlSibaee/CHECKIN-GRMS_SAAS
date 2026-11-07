<?php

namespace App\Jobs;

use App\Jobs\Concerns\RunsForHotel;
use App\Services\AuthenticaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * The password of a reservation as a one time code on WhatsApp (Authentica).
 * Stored encrypted, because it holds the code.
 */
class SendGuestOtp implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsForHotel;

    public $otp;
    public $mobile;

    public function __construct(string $otp, string $mobile)
    {
        $this->otp = $otp;
        $this->mobile = $mobile;
        $this->rememberHotel();
    }

    protected function run(): void
    {
        app(AuthenticaService::class)->sendOtpOrFail($this->otp, $this->mobile);
    }
}
