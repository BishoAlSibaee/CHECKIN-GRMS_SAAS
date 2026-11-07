<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class PmsDifference extends Model
{
    use BelongsToHotel;
    public $table = 'pms_differences';
    protected $guarded = [];
    protected $casts = ['resolved' => 'boolean', 'day' => 'date:Y-m-d'];
}
