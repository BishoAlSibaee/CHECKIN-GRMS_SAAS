<?php

namespace App\Services;

use App\Models\Installer;
use App\Models\InstallerSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The login of an installer of the platform: user name, password and always the code of an authenticator app. The first login of an installer has no app yet: the
 * password is right, so the server gives the secret (and the text of its QR code) and the same login is made again with the first code of the app, which turns the
 * second step on and gives the recovery codes (once). Wrong tries are counted for the user name and for the address and lock the login for a while.
 */
class InstallerAuth
{
    /**
     * @return array ['ok', 'status', 'error', 'second_step' => bool, 'setup' => ['secret','uri']|null, 'token', 'installer', 'recovery_codes']
     */
    public function login(string $username, string $password, ?string $code, string $ip, string $device = ''): array
    {
        $username = strtolower(trim($username));
        $keys = ['installer-login:user:'.$username, 'installer-login:ip:'.$ip];
        foreach ($keys as $key) {
          if (Cache::has($key.':locked')) {
            return $this->no(429, 'too many wrong tries, try again later');
          }
        }
        $installer = Installer::where('username', $username)->where('active', true)->first();
        $passwordOk = Hash::check($password, $installer ? $installer->password : Hash::make('no-such-installer'));
        if ($installer === null || !$passwordOk) {
          return $this->failed($keys, $username, $ip);
        }

        $recovery = null;
        $blank = $code === null || trim($code) === '';
        if (!$installer->totp_enabled) {
          if (!$installer->totp_secret) {
            $installer->forceFill(['totp_secret' => Totp::newSecret()])->save();
          }
          if ($blank) {
            // the password was right: the app of the installer is set up with this secret (this is not a wrong try)
            return ['ok' => false, 'status' => 401, 'error' => 'set up the authenticator app and give its first code', 'second_step' => true,
                    'setup' => ['secret' => $installer->totp_secret, 'uri' => Totp::uri($installer->totp_secret, $installer->username, config('installer.issuer'))]];
          }
          $step = Totp::verify((string) $installer->totp_secret, $code);
          if ($step === null) {
            return $this->failed($keys, $username, $ip);
          }
          $installer->forceFill(['totp_enabled' => true, 'totp_last_step' => $step])->save();
          $recovery = $this->newRecoveryCodes($installer);
        }
        else {
          if ($blank) {
            return ['ok' => false, 'status' => 401, 'error' => 'the code of the authenticator app is needed', 'second_step' => true, 'setup' => null];
          }
          if (!$this->secondStep($installer, $code)) {
            return $this->failed($keys, $username, $ip);
          }
        }
        foreach ($keys as $key) {
          Cache::forget($key);
        }
        $installer->forceFill(['last_login_at' => now()])->save();
        return ['ok' => true, 'status' => 200, 'error' => '', 'second_step' => false, 'setup' => null, 'token' => $this->newSession($installer, $ip, $device), 'installer' => $installer, 'recovery_codes' => $recovery];
    }

    // the code of the app (once: a step that was used is not good again) or one of the recovery codes (each once)
    public function secondStep(Installer $installer, string $code): bool
    {
        $step = Totp::verify((string) $installer->totp_secret, $code);
        if ($step !== null && $step > (int) $installer->totp_last_step) {
          $installer->forceFill(['totp_last_step' => $step])->save();
          return true;
        }
        $hashes = (array) json_decode((string) $installer->recovery_codes, true);
        $given = hash('sha256', strtolower(str_replace(['-', ' '], '', trim($code))));
        foreach ($hashes as $i => $hash) {
          if (hash_equals($hash, $given)) {
            unset($hashes[$i]);
            $installer->forceFill(['recovery_codes' => json_encode(array_values($hashes))])->save();
            return true;
          }
        }
        return false;
    }

    public function newRecoveryCodes(Installer $installer): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
          $codes[] = strtolower(Str::random(5)).'-'.strtolower(Str::random(5));
        }
        $installer->forceFill(['recovery_codes' => json_encode(array_map(function ($c) { return hash('sha256', str_replace('-', '', $c)); }, $codes))])->save();
        return $codes;
    }

    public function newSession(Installer $installer, string $ip, string $device = ''): string
    {
        $token = Str::random(64);
        InstallerSession::create([
          'installer_id' => $installer->id, 'token_hash' => hash('sha256', $token), 'ip' => $ip, 'device' => substr($device, 0, 120),
          'expires_at' => now()->addHours((int) config('installer.session_hours')), 'last_used_at' => now(),
        ]);
        return $token;
    }

    // the session of a token that is good, renewed by its use; null when there is none
    public function session(?string $token): ?InstallerSession
    {
        if ($token === null || $token === '') {
          return null;
        }
        $session = InstallerSession::where('token_hash', hash('sha256', $token))->first();
        if ($session === null || $session->expires_at->isPast()) {
          return null;
        }
        $installer = $session->installer;
        if ($installer === null || !$installer->active) {
          return null;
        }
        $session->forceFill(['last_used_at' => now(), 'expires_at' => now()->addHours((int) config('installer.session_hours'))])->save();
        return $session;
    }

    private function failed(array $keys, string $username, string $ip): array
    {
        foreach ($keys as $key) {
          $count = (int) Cache::get($key, 0) + 1;
          Cache::put($key, $count, now()->addMinutes((int) config('installer.login_lock_minutes')));
          if ($count >= (int) config('installer.login_attempts')) {
            Cache::put($key.':locked', true, now()->addMinutes((int) config('installer.login_lock_minutes')));
            Cache::forget($key);
            Log::channel('token_audit')->warning('installer login locked', ['username' => $username, 'ip' => $ip]);
          }
        }
        return $this->no(401, 'the user name, the password or the code is wrong');
    }

    private function no(int $status, string $error): array
    {
        return ['ok' => false, 'status' => $status, 'error' => $error, 'second_step' => false, 'setup' => null];
    }
}
