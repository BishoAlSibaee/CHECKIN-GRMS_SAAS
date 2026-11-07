<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class PmsCharge extends Model
{
    use BelongsToHotel;
    public $table = 'pms_charges';
    protected $guarded = [];
    protected $casts = ['next_attempt_at' => 'datetime', 'posted_at' => 'datetime'];
}
