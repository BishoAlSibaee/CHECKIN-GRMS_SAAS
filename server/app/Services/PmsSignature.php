<?php

namespace App\Services;

/**
 * The signature of a message between GRMS and a PMS (docs/pms-contract.md, section 2):
 * X-Signature = hex of HMAC_SHA256(secret, X-Timestamp + "." + raw body).
 */
class PmsSignature
{
    // the message is refused when its timestamp differs from the clock by more than this
    const TOLERANCE_SECONDS = 300;

    public static function sign(string $secret, int $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    // the headers of a message GRMS sends
    public static function headers(string $keyId, string $secret, string $body, ?int $timestamp = null): array
    {
        $timestamp = $timestamp ?? time();
        return [
          'X-Key-Id' => $keyId,
          'X-Timestamp' => (string) $timestamp,
          'X-Signature' => self::sign($secret, $timestamp, $body),
        ];
    }

    public static function valid(string $secret, string $timestamp, string $body, string $signature): bool
    {
        if (!ctype_digit($timestamp) || abs(time() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
          return false;
        }
        return hash_equals(self::sign($secret, (int) $timestamp, $body), strtolower($signature));
    }
}
