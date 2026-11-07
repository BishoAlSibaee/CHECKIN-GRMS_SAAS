<?php

namespace App\Services;

/**
 * The one time codes of an authenticator app (RFC 6238: HMAC-SHA1, 6 digits, a new code every 30 seconds), as Google Authenticator and Microsoft Authenticator make them.
 */
class Totp
{
    const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const PERIOD = 30;
    const DIGITS = 6;

    // a new secret as the app wants it (base32)
    public static function newSecret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
          $secret .= self::ALPHABET[random_int(0, 31)];
        }
        return $secret;
    }

    // the text the QR code of the app holds
    public static function uri(string $secret, string $account, string $issuer = 'GRMS'): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer.':'.$account).'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD;
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0, $step), self::decode($secret), true);
        $offset = ord($hash[19]) & 0xf;
        $binary = ((ord($hash[$offset]) & 0x7f) << 24) | ((ord($hash[$offset + 1]) & 0xff) << 16) | ((ord($hash[$offset + 2]) & 0xff) << 8) | (ord($hash[$offset + 3]) & 0xff);
        return str_pad((string) ($binary % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function currentStep(?int $time = null): int
    {
        return intdiv($time ?? now()->timestamp, self::PERIOD);
    }

    /**
     * The step of the code when it is right (the last step, this one or the next, for the clocks that differ a little), otherwise null.
     * A step that was used already is refused by the caller (a code is good once).
     */
    public static function verify(string $secret, string $code, ?int $time = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
          return null;
        }
        $now = self::currentStep($time);
        foreach ([0, -1, 1] as $shift) {
          if (hash_equals(self::code($secret, $now + $shift), $code)) {
            return $now + $shift;
          }
        }
        return null;
    }

    private static function decode(string $secret): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($secret, '='))) as $char) {
          $position = strpos(self::ALPHABET, $char);
          if ($position === false) {
            continue;
          }
          $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
          if (strlen($chunk) == 8) {
            $bytes .= chr(bindec($chunk));
          }
        }
        return $bytes;
    }
}
