<?php

namespace App\Services;

use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to the Firebase Realtime Database as the server: every call carries the access key of the
 * service account, so the database can be closed to everybody else (rules ".read": false,
 * ".write": false) and the server still works.
 *
 * It is used like the Http facade, and answers with the same response object:
 *
 *   Firebase::get($this->firebaseUrl.'/'.$path.'.json');
 *   Firebase::retry(3, 100)->patch($this->firebaseUrl.'/'.$path.'.json', $data);
 */
class FirebaseDatabase
{
    const CACHE_KEY = 'firebase.database_token';

    const SCOPES = [
      'https://www.googleapis.com/auth/firebase.database',
      'https://www.googleapis.com/auth/userinfo.email',
    ];

    private $retry = null;

    // the connection to Firebase, kept open between the calls of one request (see send())
    private static $handler = null;

    // the address of the database, empty when none is set
    public function url(): string
    {
        return rtrim((string) config('services.firebase.database_url'), '/');
    }

    public function configured(): bool
    {
        return preg_match('#^https?://#', $this->url()) === 1;
    }

    // the next call is tried again when it fails
    public function retry(int $times, int $sleepMilliseconds = 0): self
    {
        $copy = clone $this;
        $copy->retry = [$times, $sleepMilliseconds];
        return $copy;
    }

    public function get(string $url, $query = null): Response
    {
        return $this->send('get', [$url, $query]);
    }

    public function put(string $url, $data = []): Response
    {
        return $this->send('put', [$url, $data]);
    }

    public function patch(string $url, $data = []): Response
    {
        return $this->send('patch', [$url, $data]);
    }

    public function post(string $url, $data = []): Response
    {
        return $this->send('post', [$url, $data]);
    }

    public function delete(string $url, $data = []): Response
    {
        return $this->send('delete', [$url, $data]);
    }

    /**
     * Change many places in one call (a "multi-location update"). $values maps a path from the root of the
     * database to the value to put there, for example
     *   ['apiTest/B1/F1/R101/TempSetPoint' => 24, 'apiTest/B1/F1/R102/TempSetPoint' => 24]
     * A value that is an array replaces everything at its path. Big lists are sent in several calls.
     * Returns true when every call was accepted.
     */
    public function updateMany(array $values, int $perCall = 400): bool
    {
        $ok = true;
        foreach (array_chunk($values, max(1, $perCall), true) as $part) {
          try {
            $response = $this->retry(3, 100)->patch($this->url().'/.json', $part);
            if (!$response->successful()) {
              $ok = false;
              Log::warning('Firebase update of '.count($part).' places failed: HTTP '.$response->status());
            }
          }
          catch (RequestException | ConnectionException $e) {
            $ok = false;
            Log::warning('Firebase update of '.count($part).' places failed: '.$e->getMessage());
          }
        }
        return $ok;
    }

    private function send(string $method, array $arguments): Response
    {
        if (!preg_match('#^https?://#', $arguments[0])) {
          Log::warning('Firebase call skipped, FIREBASE_DATABASE_URL is not set: '.$arguments[0]);
          return $this->notAvailable();
        }

        // Laravel builds a new client for every call, which opens a new connection each time (about three
        // round trips before the first byte). One handler shared by all the calls of this request keeps the
        // connection open, so only the first call pays for it.
        $request = Http::timeout(15)->setHandler(self::$handler ?: self::$handler = \GuzzleHttp\choose_handler());
        if ($this->retry !== null) {
          $request = $request->retry($this->retry[0], $this->retry[1]);
        }
        $token = $this->accessToken();
        if ($token !== null) {
          $request = $request->withToken($token);
        }

        $response = $request->{$method}(...$arguments);
        if ($token !== null && $response->status() == 401) {
          Cache::forget(self::CACHE_KEY);
        }
        return $response;
    }

    private function accessToken(): ?string
    {
        $account = app(GoogleServiceAccount::class);
        return $account->configured() ? $account->accessToken(self::SCOPES, self::CACHE_KEY) : null;
    }

    private function notAvailable(): Response
    {
        return new Response(new PsrResponse(503, ['Content-Type' => 'application/json'], json_encode(['error' => 'Firebase is not configured'])));
    }
}
