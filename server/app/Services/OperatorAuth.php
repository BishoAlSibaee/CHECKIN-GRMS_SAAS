<?php

namespace App\Services;

use App\Models\Operator;
use App\Models\OperatorSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The login of an operator: email and password, and the code of an authenticator app when the operator turned it on (it is optional). A session
 * is a token whose hash is kept; it ends after some hours without use. Wrong tries are counted for the email and for the address; after a few
 * the login is locked for a while, even with the right answers.
 */
class OperatorAuth
{
    /**
     * @return array ['ok' => bool, 'status' => int, 'error' => string, 'second_step' => bool, 'token' => string, 'operator' => Operator]
     */
    public function login(string $email, string $password, ?string $code, string $ip, string $device = ''): array
    {
        $email = strtolower(trim($email));
        $keys = ['admin-login:email:'.$email, 'admin-login:ip:'.$ip];
        foreach ($keys as $key) {
          if (Cache::has($key.':locked')) {
            return $this->no(429, 'too many wrong tries, try again later');
          }
        }

        $operator = Operator::where('email', $email)->where('active', true)->first();
        // the same answer and the same work whether the email exists or not
        $passwordOk = Hash::check($password, $operator ? $operator->password : Hash::make('no-such-operator'));
        if ($operator === null || !$passwordOk) {
          return $this->failed($keys, $email, $ip);
        }

        if ($operator->totp_enabled) {
          if ($code === null || trim($code) === '') {
            // the password was right: the app asks for the code (this is not a wrong try)
            return ['ok' => false, 'status' => 401, 'error' => 'the code of the authenticator app is needed', 'second_step' => true];
          }
          if (!$this->secondStep($operator, $code)) {
            return $this->failed($keys, $email, $ip);
          }
        }

        foreach ($keys as $key) {
          Cache::forget($key);
        }
        $operator->forceFill(['last_login_at' => now()])->save();
        return ['ok' => true, 'status' => 200, 'error' => '', 'second_step' => false, 'token' => $this->newSession($operator, $ip, $device), 'operator' => $operator];
    }

    // the code of the app (once: a step that was used is not good again) or one of the recovery codes (each once)
    public function secondStep(Operator $operator, string $code): bool
    {
        $step = Totp::verify((string) $operator->totp_secret, $code);
        if ($step !== null && $step > (int) $operator->totp_last_step) {
          $operator->forceFill(['totp_last_step' => $step])->save();
          return true;
        }
        $hashes = (array) json_decode((string) $operator->recovery_codes, true);
        $given = hash('sha256', strtolower(str_replace(['-', ' '], '', trim($code))));
        foreach ($hashes as $i => $hash) {
          if (hash_equals($hash, $given)) {
            unset($hashes[$i]);
            $operator->forceFill(['recovery_codes' => json_encode(array_values($hashes))])->save();
            return true;
          }
        }
        return false;
    }

    // eight codes for a lost phone, shown once (only their hashes are kept)
    public function newRecoveryCodes(Operator $operator): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
          $codes[] = strtolower(Str::random(5)).'-'.strtolower(Str::random(5));
        }
        $operator->forceFill(['recovery_codes' => json_encode(array_map(function ($c) { return hash('sha256', str_replace('-', '', $c)); }, $codes))])->save();
        return $codes;
    }

    public function newSession(Operator $operator, string $ip, string $device = ''): string
    {
        $token = Str::random(64);
        OperatorSession::create([
          'operator_id' => $operator->id, 'token_hash' => hash('sha256', $token), 'ip' => $ip, 'device' => substr($device, 0, 120),
          'expires_at' => now()->addHours((int) config('admin.session_hours')), 'last_used_at' => now(),
        ]);
        return $token;
    }

    // the session of a token that is good, renewed by its use; null when there is none
    public function session(?string $token): ?OperatorSession
    {
        if ($token === null || $token === '') {
          return null;
        }
        $session = OperatorSession::where('token_hash', hash('sha256', $token))->first();
        if ($session === null || $session->expires_at->isPast()) {
          return null;
        }
        $operator = $session->operator;
        if ($operator === null || !$operator->active) {
          return null;
        }
        $session->forceFill(['last_used_at' => now(), 'expires_at' => now()->addHours((int) config('admin.session_hours'))])->save();
        return $session;
    }

    private function failed(array $keys, string $email, string $ip): array
    {
        foreach ($keys as $key) {
          $count = (int) Cache::get($key, 0) + 1;
          Cache::put($key, $count, now()->addMinutes((int) config('admin.login_lock_minutes')));
          if ($count >= (int) config('admin.login_attempts')) {
            Cache::put($key.':locked', true, now()->addMinutes((int) config('admin.login_lock_minutes')));
            Cache::forget($key);
            Log::channel('token_audit')->warning('operator login locked', ['email' => $email, 'ip' => $ip]);
          }
        }
        return $this->no(401, 'the email, the password or the code is wrong');
    }

    private function no(int $status, string $error): array
    {
        return ['ok' => false, 'status' => $status, 'error' => $error, 'second_step' => false];
    }
}
