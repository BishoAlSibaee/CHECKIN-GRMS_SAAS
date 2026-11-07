<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class PmsEvent extends Model
{
    use BelongsToHotel;
    public $table = 'pms_events';
    protected $guarded = [];
}
