<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The Google service account of the installation (the file named in
 * config('services.firebase.credentials_file'), relative to storage/app) and the access keys
 * it can get for Firebase Cloud Messaging and the Firebase database.
 */
class GoogleServiceAccount
{
    private $files = [];

    public function configured(): bool
    {
        return $this->credentials() !== null;
    }

    public function projectId(): ?string
    {
        $credentials = $this->credentials();
        return $credentials ? $credentials['project_id'] : null;
    }

    /**
     * An access key for the given scopes, kept until a little before it ends. Null when there is
     * no service account or Google refuses.
     *
     * @param string|array $scopes
     */
    public function accessToken($scopes, string $cacheKey): ?string
    {
        $cached = Cache::get($cacheKey);
        if ($cached) {
          return $cached;
        }
        $credentials = $this->credentials();
        if ($credentials === null) {
          return null;
        }

        try {
          $response = Http::timeout(15)->asForm()->post($credentials['token_uri'], [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $this->signedRequest($credentials, implode(' ', (array) $scopes)),
          ]);
        }
        catch (ConnectionException $e) {
          Log::error('Google login failed: '.$e->getMessage());
          return null;
        }
        if (!$response->successful() || !$response->json('access_token')) {
          Log::error('Google login refused: '.$response->body());
          return null;
        }
        $seconds = max(60, (int) $response->json('expires_in', 3600) - 120);
        Cache::put($cacheKey, $response->json('access_token'), $seconds);
        return $response->json('access_token');
    }

    /**
     * A Firebase custom token: the app gives it to Firebase Authentication (signInWithCustomToken) and from then on the database
     * rules see its uid and its claims (auth.uid, auth.token.<claim>). It is signed here with the key of the service account, nothing
     * is sent to Google. Null when there is no service account.
     *
     * @param array $claims  what the rules can read, for example ['hotel' => 'Sheraton', 'kind' => 'staff']
     */
    public function customToken(string $uid, array $claims, int $seconds = 3600): ?string
    {
        $credentials = $this->credentials();
        if ($credentials === null) {
          return null;
        }
        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64Url(json_encode([
          'iss' => $credentials['client_email'],
          'sub' => $credentials['client_email'],
          'aud' => 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit',
          'iat' => $now,
          'exp' => $now + min(3600, max(60, $seconds)),
          'uid' => substr($uid, 0, 128),
          'claims' => $claims,
        ]));
        openssl_sign($header.'.'.$payload, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        return $header.'.'.$payload.'.'.$this->base64Url($signature);
    }

    // the signed statement (JWT, RS256) that proves we own the service account
    private function signedRequest(array $credentials, string $scope): string
    {
        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64Url(json_encode([
          'iss' => $credentials['client_email'],
          'scope' => $scope,
          'aud' => $credentials['token_uri'],
          'iat' => $now,
          'exp' => $now + 3600,
        ]));
        openssl_sign($header.'.'.$claims, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        return $header.'.'.$claims.'.'.$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function credentials(): ?array
    {
        $file = config('services.firebase.credentials_file');
        $key = (string) $file;
        if (!array_key_exists($key, $this->files)) {
          $this->files[$key] = $this->readCredentials($file);
        }
        return $this->files[$key];
    }

    private function readCredentials($file): ?array
    {
        $path = $file ? storage_path('app/'.ltrim($file, '/\\')) : null;
        if ($path === null || !is_file($path)) {
          Log::warning('Firebase service account file not found: '.$file);
          return null;
        }
        $json = json_decode(file_get_contents($path), true);
        foreach (['project_id', 'client_email', 'private_key', 'token_uri'] as $key) {
          if (!is_array($json) || empty($json[$key])) {
            Log::error('Firebase service account file has no '.$key);
            return null;
          }
        }
        return $json;
    }
}
