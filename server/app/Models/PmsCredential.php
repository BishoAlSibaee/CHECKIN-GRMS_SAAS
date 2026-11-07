<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Not a tenant model on purpose: the hotel of an incoming message is found from the key id, before any hotel is active.
 */
class PmsCredential extends Model
{
    public $table = 'pms_credentials';
    protected $guarded = [];
    protected $hidden = ['secret'];
    protected $casts = ['secret' => 'encrypted', 'active' => 'boolean', 'rotated_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function hotel()
    {
        return $this->belongsTo(Hotel::class);
    }

    // a new credential of a direction for a hotel (the old one, if any, stops working at once). Returns [credential, the secret to show once].
    public static function issue(Hotel $hotel, string $direction): array
    {
        $secret = Str::random(48);
        $old = static::where('hotel_id', $hotel->id)->where('direction', $direction)->first();
        $keyId = 'grms-'.$hotel->slug.'-'.$direction.'-'.Str::lower(Str::random(6));
        if ($old != null) {
          $old->delete();
        }
        $credential = static::create([
          'hotel_id' => $hotel->id, 'direction' => $direction, 'key_id' => $keyId, 'secret' => $secret,
          'rotated_at' => $old != null ? now() : null,
        ]);
        return [$credential, $secret];
    }
}
