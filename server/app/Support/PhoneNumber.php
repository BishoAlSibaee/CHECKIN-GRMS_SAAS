<?php

namespace App\Support;

/**
 * The mobile numbers the hotels keep are local (05xxxxxxxx in Saudi Arabia, 09xxxxxxxx in Syria); the providers of SMS and WhatsApp want the country code.
 */
class PhoneNumber
{
    /** only the digits, with the country code: 0512345678 -> 966512345678, +963912345678 -> 963912345678, 00966512345678 -> 966512345678 */
    public static function digits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($digits, '00') === 0) {
          $digits = substr($digits, 2);
        }
        if (strpos($digits, '05') === 0 && strlen($digits) == 10) {
          return '966'.substr($digits, 1);
        }
        if (strpos($digits, '09') === 0 && strlen($digits) == 10) {
          return '963'.substr($digits, 1);
        }
        return $digits;
    }

    /** the form the hotels keep: +966512345678 -> 0512345678, +963912345678 -> 0912345678 (another country: the digits with the country code) */
    public static function local(string $phone): string
    {
        $digits = self::digits($phone);
        foreach (['966', '963'] as $code) {
          if (strpos($digits, $code) === 0 && strlen($digits) == 12) {
            return '0'.substr($digits, 3);
          }
        }
        return $digits;
    }

    /** with a plus: +966512345678 */
    public static function international(string $phone): string
    {
        $digits = self::digits($phone);
        return $digits === '' ? $phone : '+'.$digits;
    }
}
