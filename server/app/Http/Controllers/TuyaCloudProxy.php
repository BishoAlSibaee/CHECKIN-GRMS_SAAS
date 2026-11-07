<?php

namespace App\Http\Controllers;

use App\Services\TuyaService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

/**
 * The calls of the app that programs the smart devices to the cloud of the smart home (the infrared remotes, the tests of the door locks).
 * The app does not sign them any more and does not hold the secret of the cloud project: it says what it wants (the method, the path, the body) and the
 * server signs it with the account of the hotel. Only the paths that the app needs are allowed, and only for the staff who program the devices.
 */
class TuyaCloudProxy extends Controller
{
    // the paths of the infrared service, and of the lock service (a ticket and the door opened by it)
    private const ALLOWED = [
      '#^/v[12]\.0/infrareds/[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*(\?[A-Za-z0-9_=&.-]*)?$#',
      '#^/v1\.0/devices/[A-Za-z0-9_-]+/door-lock/(password-ticket|password-free/open-door)$#',
    ];

    public function call(Request $request)
    {
        $validator = Validator::make($request->all(), [
          'method' => 'required|in:GET,POST,PUT,DELETE',
          'path' => 'required|string|max:300',
          'body' => 'nullable',
        ]);
        if ($validator->fails()) {
          return response(['result' => 'failed', 'error' => $validator->errors()], 422);
        }
        $path = (string) $request->input('path');
        $allowed = false;
        foreach (self::ALLOWED as $pattern) {
          if (preg_match($pattern, $path)) {
            $allowed = true;
            break;
          }
        }
        if (!$allowed || strpos($path, '..') !== false) {
          return response(['result' => 'failed', 'error' => 'this path is not allowed'], 422);
        }
        $body = $request->input('body');
        if (is_string($body)) {
          $body = $body === '' ? null : json_decode($body, true);
        }
        if ($body !== null && !is_array($body)) {
          return response(['result' => 'failed', 'error' => 'the body must be an object'], 422);
        }

        $tuya = app(TuyaService::class);
        $answer = $this->ask($tuya, strtoupper($request->input('method')), $path, $body, false);
        if ($answer === null) {
          return response(['result' => 'failed', 'error' => 'the smart home cloud did not answer, or this hotel has no account for it'], 502);
        }
        // the answer of the cloud as it is: the app reads "success" and "result" from it
        return response($answer, 200)->header('Content-Type', 'application/json');
    }

    // the call with the access token of the hotel (kept until it ends); when the cloud says that the token is not good a new one is asked once
    private function ask(TuyaService $tuya, string $method, string $path, ?array $body, bool $renewed): ?string
    {
        $token = $this->accessToken($tuya, $renewed);
        if ($token === null) {
          return null;
        }
        $answer = $tuya->request($method, $path, $body, $token);
        $decoded = json_decode((string) $answer, true);
        if (!$renewed && is_array($decoded) && ($decoded['success'] ?? true) === false && in_array((int) ($decoded['code'] ?? 0), [1010, 1011], true)) {
          return $this->ask($tuya, $method, $path, $body, true);
        }
        return $answer;
    }

    private function accessToken(TuyaService $tuya, bool $renew): ?string
    {
        $key = 'tuya.access.'.Tenant::hotel()->id;
        if ($renew) {
          Cache::forget($key);
        }
        $cached = Cache::get($key);
        if ($cached) {
          return $cached;
        }
        $answer = json_decode((string) $tuya->request('GET', '/v1.0/token?grant_type=1'), true);
        $access = $answer['result']['access_token'] ?? null;
        if (!($answer['success'] ?? false) || !$access) {
          return null;
        }
        $seconds = max(60, ((int) ($answer['result']['expire_time'] ?? 7200)) - 300);
        Cache::put($key, $access, $seconds);
        return $access;
    }
}
