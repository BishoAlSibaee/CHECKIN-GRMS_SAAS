<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstallerSession extends Model
{
    public $table = 'installer_sessions';
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function installer()
    {
        return $this->belongsTo(Installer::class);
    }
}
