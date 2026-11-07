<?php

namespace App\Services\Pms;

/**
 * Tells the code that changes a room whether the change comes from the PMS (an event being applied): GRMS does not send back to the PMS
 * what the PMS has just told it (a room the PMS put out of order is not announced to the PMS again).
 */
class PmsContext
{
    private static $depth = 0;

    public static function applyingInbound(callable $work)
    {
        self::$depth++;
        try {
          return $work();
        } finally {
          self::$depth--;
        }
    }

    public static function isApplyingInbound(): bool
    {
        return self::$depth > 0;
    }
}
