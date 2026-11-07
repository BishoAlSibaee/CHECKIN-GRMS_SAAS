<?php

namespace App\Services;

use App\Exceptions\TransientFailure;
use App\Services\Concerns\ResolvesIntegration;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends the SMS of a hotel with the SMS account of that hotel.
 */
class SmsService
{
    use ResolvesIntegration;

    // what the provider answered to the last text (the status and the body), for sms:test and the logs
    private $last = null;

    public function lastResponse(): ?array
    {
        return $this->last;
    }

    /**
     * Send a text. Returns the answer of the SMS provider, null when nothing could be sent.
     */
    public function send(string $to, string $message): ?array
    {
        try {
          return $this->deliver($to, $message);
        }
        catch (TransientFailure $e) {
          return null;
        }
    }

    /**
     * Like send(), but throws TransientFailure when the provider could not be reached or is busy,
     * so that a queued job tries again. Null still means: nothing to send (SMS off, no account).
     */
    public function sendOrFail(string $to, string $message): ?array
    {
        return $this->deliver($to, $message);
    }

    // a computer for development or tests has no account: the text is written in the log so that what the guest would get can be read (never in production)
    private function logUnsent(string $to, string $message): void
    {
        if (app()->environment('local', 'testing')) {
          Log::info('SMS (not sent) to '.$to.': '.$message);
        }
    }

    private function deliver(string $to, string $message): ?array
    {
        if (config('services.sms.log_only')) {
          Log::info('SMS (not sent) to '.$to.': '.$message);
          return null;
        }
        if (!$this->enabled('sms_enabled')) {
          $this->logUnsent($to, $message);
          return null;
        }
        $token = $this->setting('sms_token', 'services.sms.token');
        if ($token == null || $token == '') {
          Log::warning('SMS not sent: no SMS account for hotel '.optional($this->currentHotel())->id);
          $this->logUnsent($to, $message);
          return null;
        }
        $url = $this->setting('sms_url', 'services.sms.url');
        $sender = $this->setting('sms_sender', 'services.sms.sender');

        try {
          $response = Http::timeout(15)->withToken($token)->acceptJson()->post($url, [
            'sender' => $sender,
            'recipients' => [config('services.sms.number_format') === 'local' ? $to : PhoneNumber::digits($to)],
            'body' => $message,
          ]);
        }
        catch (ConnectionException $e) {
          Log::error('SMS not sent to hotel '.optional($this->currentHotel())->id.': '.$e->getMessage());
          throw new TransientFailure('SMS provider not reached: '.$e->getMessage(), 0, $e);
        }
        if ($response->status() >= 500 || $response->status() == 429) {
          Log::error('SMS provider busy for hotel '.optional($this->currentHotel())->id.': HTTP '.$response->status());
          throw new TransientFailure('SMS provider answered HTTP '.$response->status());
        }
        $this->last = ['status' => $response->status(), 'body' => substr($response->body(), 0, 500)];
        // a refusal of the provider (wrong account, wrong number, no balance...) is not a reason to try again, but it must be seen
        if (!$response->successful()) {
          Log::error('SMS refused by the provider for hotel '.optional($this->currentHotel())->id.': HTTP '.$response->status().' '.substr($response->body(), 0, 300));
        }
        return $response->json();
    }

    /**
     * The text a guest receives with the password of the reservation.
     */
    public function passwordMessage(string $password): string
    {
        $template = $this->setting('sms_template', 'services.sms.template');
        $hotel = $this->currentHotel();
        return strtr($template, [
          '{hotel}' => $hotel ? $hotel->name : config('app.name'),
          '{password}' => $password,
        ]);
    }

    public function sendPassword(string $to, string $password): ?array
    {
        return $this->send($to, $this->passwordMessage($password));
    }

    public function sendPasswordOrFail(string $to, string $password): ?array
    {
        return $this->sendOrFail($to, $this->passwordMessage($password));
    }
}
