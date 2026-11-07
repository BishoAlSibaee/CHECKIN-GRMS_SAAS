<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class PmsRevenueCode extends Model
{
    use BelongsToHotel;
    public $table = 'pms_revenue_codes';
    protected $guarded = [];
}
