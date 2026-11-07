<?php

namespace App\Facades;

use App\Services\FirebaseDatabase;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\Client\Response get(string $url, $query = null)
 * @method static \Illuminate\Http\Client\Response put(string $url, $data = [])
 * @method static \Illuminate\Http\Client\Response patch(string $url, $data = [])
 * @method static \Illuminate\Http\Client\Response post(string $url, $data = [])
 * @method static \Illuminate\Http\Client\Response delete(string $url, $data = [])
 * @method static \App\Services\FirebaseDatabase retry(int $times, int $sleepMilliseconds = 0)
 *
 * @see \App\Services\FirebaseDatabase
 */
class Firebase extends Facade
{
    protected static function getFacadeAccessor()
    {
        return FirebaseDatabase::class;
    }
}
