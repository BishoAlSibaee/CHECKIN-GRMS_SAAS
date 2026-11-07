<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An installer of the platform (not a member of the staff of a hotel). Not a tenant model. */
class Installer extends Model
{
    public $table = 'installers';
    protected $guarded = [];
    protected $hidden = ['password', 'totp_secret', 'recovery_codes', 'totp_last_step'];
    protected $casts = ['active' => 'boolean', 'totp_enabled' => 'boolean', 'totp_secret' => 'encrypted', 'last_login_at' => 'datetime'];

    public function sessions()
    {
        return $this->hasMany(InstallerSession::class);
    }

    public function grants()
    {
        return $this->hasMany(InstallerHotel::class);
    }

    // the hotels this installer may enter now
    public function hotels()
    {
        return Hotel::whereIn('id', $this->grants()->whereNull('revoked_at')->pluck('hotel_id'))->where('active', true)->orderBy('name')->get();
    }

    public function mayEnter(int $hotelId): bool
    {
        return $this->active && $this->grants()->where('hotel_id', $hotelId)->whereNull('revoked_at')->exists()
            && Hotel::where('id', $hotelId)->where('active', true)->exists();
    }
}
