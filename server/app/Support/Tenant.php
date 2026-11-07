<?php

namespace App\Support;

use App\Models\Hotel;

/**
 * The hotel the current request works for.
 */
class Tenant
{
    protected static $hotel = null;

    public static function set(?Hotel $hotel)
    {
        static::$hotel = $hotel;
    }

    public static function clear()
    {
        static::$hotel = null;
    }

    public static function hotel(): ?Hotel
    {
        return static::$hotel;
    }

    public static function check(): bool
    {
        return static::$hotel !== null;
    }

    public static function id()
    {
        return static::$hotel ? static::$hotel->id : null;
    }

    /**
     * Run a piece of code as another hotel (console commands, jobs, tests).
     */
    public static function runAs(?Hotel $hotel, callable $callback)
    {
        $previous = static::$hotel;
        static::$hotel = $hotel;
        try {
          return $callback();
        }
        finally {
          static::$hotel = $previous;
        }
    }

    /**
     * The column that holds the hotel id in a table, null for shared tables.
     */
    public static function columnFor(string $table): ?string
    {
        return config('tenancy.tables.'.$table);
    }
}
