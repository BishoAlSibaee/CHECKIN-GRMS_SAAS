<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class PmsOutbox extends Model
{
    use BelongsToHotel;
    public $table = 'pms_outbox';
    protected $guarded = [];
    protected $casts = ['next_attempt_at' => 'datetime', 'sent_at' => 'datetime'];
}
