<?php

namespace App\Services\Pms;

use App\Jobs\SendPmsEvents;
use App\Models\PmsCredential;
use App\Models\PmsOutbox;
use App\Models\PmsSetting;
use App\Services\PmsSignature;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends the events that wait in the outbox of the active hotel to its PMS (docs/pms-contract.md, section 4): up to 50 in one request, signed with the
 * credential "out" of the hotel. An answer of the PMS decides each event; a failure that may pass (no connection, 408, 429, 5xx) is tried again
 * after 10 s, 1 min, 5 min, 30 min, 2 h, 6 h, and then the event goes to the review (status review). Any other 4xx is a refusal: it is not repeated.
 */
class PmsSender
{
    /**
     * @return int how many events were handled
     */
    public function deliver(): int
    {
        $setting = PmsSetting::current();
        if ($setting->protocol !== 'v1' || !$setting->pms_base_url) {
          return 0;
        }
        $credential = PmsCredential::where('hotel_id', $setting->hotel_id)->where('direction', 'out')->where('active', true)->first();
        if ($credential === null) {
          return 0;
        }

        // one sender at a time for a hotel
        $lock = Cache::lock('pms-send:'.$setting->hotel_id, 60);
        if (!$lock->get()) {
          return 0;
        }
        try {
          $handled = 0;
          while (true) {
            $rows = PmsOutbox::where('status', 'pending')->where('next_attempt_at', '<=', now())->orderBy('id')->limit((int) config('pms.max_events'))->get();
            if ($rows->count() == 0) {
              break;
            }
            $this->post($rows, $setting, $credential);
            $handled += $rows->count();
            // a batch that failed waits for its time: do not ask again at once
            if ($rows->contains(function ($row) { return $row->fresh()->status === 'pending'; })) {
              break;
            }
          }
          return $handled;
        } finally {
          $lock->release();
        }
    }

    private function post($rows, PmsSetting $setting, PmsCredential $credential): void
    {
        $body = json_encode(['events' => $rows->map(function ($row) { return json_decode($row->payload, true); })->values()->all()]);
        $url = rtrim($setting->pms_base_url, '/').'/events';
        try {
          $response = Http::withHeaders(PmsSignature::headers($credential->key_id, (string) $credential->secret, $body))
            ->withBody($body, 'application/json')->timeout(15)->post($url);
        } catch (Throwable $e) {
          $this->failed($rows, 'no_connection: '.substr($e->getMessage(), 0, 90));
          return;
        }

        $status = $response->status();
        if ($status >= 200 && $status < 300) {
          $answers = [];
          foreach ((array) $response->json('results') as $answer) {
            if (is_array($answer) && isset($answer['id'])) {
              $answers[$answer['id']] = $answer;
            }
          }
          foreach ($rows as $row) {
            $answer = $answers[$row->event_id] ?? null;
            $result = $answer['status'] ?? null;
            if (in_array($result, ['accepted', 'duplicate', 'stale'], true)) {
              $row->update(['status' => 'sent', 'sent_at' => now(), 'reason' => $result === 'accepted' ? null : $result]);
            } elseif ($result === 'rejected') {
              $row->update(['status' => 'rejected', 'reason' => substr((string) ($answer['reason'] ?? 'rejected'), 0, 120)]);
            } else {
              $this->failed(collect([$row]), 'no_answer_for_the_event');
            }
          }
          return;
        }
        if ($status === 408 || $status === 429 || $status >= 500) {
          $this->failed($rows, 'http_'.$status);
          return;
        }
        // another 4xx: the request itself is refused (a wrong credential, a bad address): not repeated; pms:retry puts them back
        foreach ($rows as $row) {
          $row->update(['status' => 'rejected', 'reason' => 'http_'.$status]);
        }
        Log::warning('The PMS of hotel '.$setting->hotel_id.' refused the events: HTTP '.$status);
    }

    // the events try again later, or go to the review when the last delay has passed
    private function failed($rows, string $why): void
    {
        $schedule = config('pms.retry_seconds');
        $soonest = null;
        foreach ($rows as $row) {
          $attempts = (int) $row->attempts + 1;
          if ($attempts > count($schedule)) {
            $row->update(['attempts' => $attempts, 'status' => 'review', 'next_attempt_at' => null, 'reason' => $why]);
            continue;
          }
          $delay = (int) $schedule[$attempts - 1];
          $row->update(['attempts' => $attempts, 'next_attempt_at' => now()->addSeconds($delay), 'reason' => $why]);
          $soonest = $soonest === null ? $delay : min($soonest, $delay);
        }
        if ($soonest !== null) {
          SendPmsEvents::dispatch()->delay(now()->addSeconds($soonest));
        }
    }
}
