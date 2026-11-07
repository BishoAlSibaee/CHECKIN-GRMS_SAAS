<?php

namespace App\Services;

use App\Exceptions\TransientFailure;
use App\Services\Concerns\ResolvesIntegration;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a one time code to the guest by WhatsApp (Authentica).
 */
class AuthenticaService
{
    use ResolvesIntegration;

    /**
     * Returns the answer of the provider as text, null when nothing could be sent.
     */
    public function sendOtp(string $otp, string $phone): ?string
    {
        try {
          return $this->deliver($otp, $phone);
        }
        catch (TransientFailure $e) {
          return null;
        }
    }

    /**
     * Like sendOtp(), but throws TransientFailure when the provider could not be reached or is busy,
     * so that a queued job tries again. Null still means: nothing to send (code off, no key).
     */
    public function sendOtpOrFail(string $otp, string $phone): ?string
    {
        return $this->deliver($otp, $phone);
    }

    private function deliver(string $otp, string $phone): ?string
    {
        if (!$this->enabled('otp_enabled')) {
          return null;
        }
        $key = $this->setting('authentica_key', 'services.authentica.key');
        if ($key == null || $key == '') {
          Log::warning('WhatsApp code not sent: no Authentica key for hotel '.optional($this->currentHotel())->id);
          return null;
        }

        try {
          $response = Http::timeout(15)
            ->withHeaders(['X-Authorization' => $key])
            ->acceptJson()
            ->post(config('services.authentica.url'), [
              'method' => 'whatsapp',
              'phone' => $this->internationalNumber($phone),
              'template_id' => 2,
              'fallback_email' => config('services.authentica.fallback_email'),
              'otp' => $otp,
            ]);
        }
        catch (ConnectionException $e) {
          Log::error('WhatsApp code not sent: '.$e->getMessage());
          throw new TransientFailure('Authentica not reached: '.$e->getMessage(), 0, $e);
        }
        if ($response->status() >= 500 || $response->status() == 429) {
          Log::error('Authentica busy: HTTP '.$response->status());
          throw new TransientFailure('Authentica answered HTTP '.$response->status());
        }
        if (!$response->successful()) {
          Log::error('WhatsApp code refused by Authentica for hotel '.optional($this->currentHotel())->id.': HTTP '.$response->status().' '.substr($response->body(), 0, 300));
        }
        return $response->body();
    }

    // 05xxxxxxxx is a Saudi number, 09xxxxxxxx a Syrian one
    public function internationalNumber(string $phone): string
    {
        return PhoneNumber::international($phone);
    }
}
