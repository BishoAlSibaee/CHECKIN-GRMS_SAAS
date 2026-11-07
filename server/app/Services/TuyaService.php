<?php

namespace App\Services;

use App\Services\Concerns\ResolvesIntegration;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Talks to the Tuya cloud (door locks) with the Tuya account of the hotel, or the account of
 * the whole installation. The secret stays on the server: the apps do not sign anything.
 */
class TuyaService
{
    use ResolvesIntegration;

    public function clientId(): ?string
    {
        return $this->setting('tuya_client_id', 'services.tuya.client_id');
    }

    public function clientSecret(): ?string
    {
        return $this->setting('tuya_client_secret', 'services.tuya.client_secret');
    }

    public function baseUrl(): string
    {
        return rtrim(config('services.tuya.base_url'), '/');
    }

    /**
     * The headers Tuya wants on a request, signed with the secret.
     * $path starts with / and includes the query string.
     */
    public function signedHeaders(string $method, string $path, string $body = '', ?string $accessToken = null, ?int $time = null): array
    {
        $time = $time ?: (int) (microtime(true) * 1000);
        $stringToSign = strtoupper($method)."\n".hash('sha256', $body)."\n\n".$path;
        $sign = strtoupper(hash_hmac('sha256', $this->clientId().$accessToken.$time.$stringToSign, (string) $this->clientSecret()));

        $headers = [
          'client_id' => $this->clientId(),
          't' => (string) $time,
          'sign_method' => 'HMAC-SHA256',
          'sign' => $sign,
        ];
        if ($accessToken) {
          $headers['access_token'] = $accessToken;
        }
        return $headers;
    }

    /**
     * A call signed here, with the account of the hotel. Returns the answer as text, null when
     * Tuya could not be reached or no account is set.
     */
    public function request(string $method, string $path, ?array $body = null, ?string $accessToken = null): ?string
    {
        if (!$this->clientId() || !$this->clientSecret()) {
          Log::warning('Tuya call refused: no Tuya account for hotel '.optional($this->currentHotel())->id);
          return null;
        }
        $json = $body === null ? '' : json_encode($body);
        return $this->send($method, $path, $this->signedHeaders($method, $path, $json, $accessToken), $json);
    }

    /**
     * A call an app signed itself (old apps): it only adds the client id of the hotel.
     * $headers are t, sign, sign_method and access_token as the app made them.
     */
    public function forward(string $method, string $path, array $headers, ?array $body = null): ?string
    {
        if (!$this->clientId()) {
          Log::warning('Tuya call refused: no Tuya client id for hotel '.optional($this->currentHotel())->id);
          return null;
        }
        $json = $body === null ? '' : json_encode($body);
        return $this->send($method, $path, ['client_id' => $this->clientId()] + $headers, $json);
    }

    /**
     * Makes (or updates) an account of the smart home app: the Android apps log in with it and the devices of a hotel are kept in it. Done by the cloud, so no code is sent to an
     * e-mail. The schema is the one of the app of the Tuya project (services.tuya.app_schema). Returns ['ok' => bool, 'uid' => ?string, 'error' => string].
     */
    public function createAppAccount(string $email, string $password): array
    {
        $schema = (string) config('services.tuya.app_schema');
        if ($schema === '') {
          return ['ok' => false, 'uid' => null, 'error' => 'the schema of the Tuya app is not set on the server (TUYA_APP_SCHEMA)'];
        }
        if (!$this->clientId() || !$this->clientSecret()) {
          return ['ok' => false, 'uid' => null, 'error' => 'the server has no Tuya project keys: put TUYA_CLIENT_ID and TUYA_CLIENT_SECRET in the .env of the server (or the keys of this hotel)'];
        }
        $token = json_decode((string) $this->request('GET', '/v1.0/token?grant_type=1'), true);
        $access = $token['result']['access_token'] ?? null;
        if (!($token['success'] ?? false) || !$access) {
          return ['ok' => false, 'uid' => null, 'error' => 'the Tuya cloud refused the project: '.($token['msg'] ?? 'no answer')];
        }
        $answer = json_decode((string) $this->request('POST', '/v1.0/apps/'.rawurlencode($schema).'/user', [
          'country_code' => (string) config('services.tuya.country_code'), 'username' => $email, 'password' => md5($password), 'username_type' => 2,
        ], $access), true);
        if (!($answer['success'] ?? false)) {
          return ['ok' => false, 'uid' => null, 'error' => 'the Tuya cloud did not make the account: '.($answer['msg'] ?? 'no answer').(isset($answer['code']) ? ' ('.$answer['code'].')' : '')];
        }
        return ['ok' => true, 'uid' => (string) ($answer['result']['uid'] ?? $answer['result'] ?? ''), 'error' => ''];
    }

    private function send(string $method, string $path, array $headers, string $json): ?string
    {
        try {
          $request = Http::timeout(15)->withHeaders($headers);
          if ($json !== '') {
            $request = $request->withBody($json, 'application/json');
          }
          return $request->send(strtoupper($method), $this->baseUrl().$path)->body();
        }
        catch (ConnectionException $e) {
          Log::error('Tuya not reached: '.$e->getMessage());
          return null;
        }
    }
}
