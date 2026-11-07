<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstallerHotel extends Model
{
    public $table = 'installer_hotels';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['granted_at' => 'datetime', 'revoked_at' => 'datetime'];
}
