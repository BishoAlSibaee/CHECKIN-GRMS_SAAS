<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Push notifications with Firebase Cloud Messaging (the HTTP v1 API).
 *
 * One Firebase account serves all hotels: the service account file named in
 * config('services.firebase.credentials_file') (relative to storage/app).
 * The certificate of Google is always checked.
 *
 * send() answers in the shape the application already read from the old API:
 *   ['success' => 1, 'failure' => 0, 'results' => [['message_id' => '...']]]
 *   ['success' => 0, 'failure' => 1, 'results' => [['error' => 'UNREGISTERED']]]
 */
class FcmService
{
    const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    const TOKEN_CACHE_KEY = 'fcm.access_token';

    public function configured(): bool
    {
        return app(GoogleServiceAccount::class)->configured();
    }

    public function projectId(): ?string
    {
        return app(GoogleServiceAccount::class)->projectId();
    }

    /**
     * The key that lets us send messages, kept until a little before it ends.
     */
    public function accessToken(): ?string
    {
        return app(GoogleServiceAccount::class)->accessToken(self::SCOPE, self::TOKEN_CACHE_KEY);
    }

    /**
     * @param array $data         values the app reads, they are sent as text
     * @param array|null $notification  ['title' => ..., 'body' => ...] shown by the phone itself
     * @param array $options  priority: 'high' (default) wakes a sleeping Android phone, 'normal' waits until the
     *                        phone wakes by itself; ttl: seconds the message is kept for a phone that is off
     *                        (default is Google's, 4 weeks)
     */
    public function send(string $token, array $data = [], ?array $notification = null, array $options = []): array
    {
        $token = trim(str_replace('"', '', $token));
        if ($token === '') {
          return $this->failure('MissingRegistration');
        }
        if (!$this->configured()) {
          return $this->failure('NotConfigured');
        }
        $accessToken = $this->accessToken();
        if ($accessToken === null) {
          return $this->failure('AuthenticationFailed');
        }

        // Everything this application sends is meant to be seen now (an order, a command, a message to the
        // room). A message of normal priority is held back while an Android phone sleeps (Doze).
        $message = ['token' => $token, 'android' => ['priority' => strtoupper($options['priority'] ?? 'high')]];
        if (!empty($options['ttl'])) {
          $message['android']['ttl'] = ((int) $options['ttl']).'s';
        }
        if (count($data) > 0) {
          $message['data'] = $this->asText($data);
        }
        if ($notification !== null) {
          $message['notification'] = $this->asText($notification);
        }

        try {
          $response = Http::timeout(15)->withToken($accessToken)->acceptJson()
            ->post('https://fcm.googleapis.com/v1/projects/'.$this->projectId().'/messages:send', ['message' => $message]);
        }
        catch (ConnectionException $e) {
          Log::error('Push not sent: '.$e->getMessage());
          return $this->failure('Unavailable');
        }

        if ($response->successful()) {
          return ['success' => 1, 'failure' => 0, 'results' => [['message_id' => $response->json('name')]]];
        }
        if ($response->status() == 401) {
          Cache::forget(self::TOKEN_CACHE_KEY);
        }
        return $this->failure($this->errorName($response->json()), $response->status());
    }

    /**
     * True when a push that failed is worth trying again later: Firebase could not be reached, our login was
     * refused, or Google is busy. A device that is gone or a bad token is not.
     */
    public static function isTransient(array $answer): bool
    {
        if (($answer['success'] ?? 0) == 1) {
          return false;
        }
        $error = $answer['results'][0]['error'] ?? '';
        return in_array($error, ['Unavailable', 'AuthenticationFailed', 'UNAVAILABLE', 'INTERNAL', 'QUOTA_EXCEEDED'])
            || ($answer['status'] ?? 0) >= 500
            || ($answer['status'] ?? 0) == 429;
    }

    // Firebase wants every value of "data" as text
    private function asText(array $values): array
    {
        $text = [];
        foreach ($values as $key => $value) {
          if (is_bool($value)) {
            $text[$key] = $value ? 'true' : 'false';
          }
          elseif (is_array($value) || is_object($value)) {
            $text[$key] = json_encode($value);
          }
          else {
            $text[$key] = (string) $value;
          }
        }
        return $text;
    }

    private function errorName($body): string
    {
        foreach ((array) ($body['error']['details'] ?? []) as $detail) {
          if (!empty($detail['errorCode'])) {
            return $detail['errorCode'];
          }
        }
        return $body['error']['status'] ?? 'Unknown';
    }

    private function failure(string $error, int $status = 0): array
    {
        return ['success' => 0, 'failure' => 1, 'status' => $status, 'results' => [['error' => $error]]];
    }
}
