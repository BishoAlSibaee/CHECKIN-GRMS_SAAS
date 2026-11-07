<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Someone who runs the platform (not a member of the staff of a hotel). Not a tenant model: an operator sees every hotel.
 */
class Operator extends Model
{
    public $table = 'operators';
    protected $guarded = [];
    protected $hidden = ['password', 'totp_secret', 'recovery_codes', 'totp_last_step'];
    protected $casts = ['active' => 'boolean', 'totp_enabled' => 'boolean', 'totp_secret' => 'encrypted', 'last_login_at' => 'datetime'];

    public function sessions()
    {
        return $this->hasMany(OperatorSession::class);
    }
}
