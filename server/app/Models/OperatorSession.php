<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OperatorSession extends Model
{
    public $table = 'operator_sessions';
    protected $guarded = [];
    protected $casts = ['expires_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }
}
