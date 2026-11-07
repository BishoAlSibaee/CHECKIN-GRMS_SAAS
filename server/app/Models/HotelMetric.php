<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The numbers of a hotel for a day (hotel_metrics_daily). Not a tenant model: the dashboard of the operators reads every hotel.
 */
class HotelMetric extends Model
{
    public $table = 'hotel_metrics_daily';
    protected $guarded = [];
    protected $casts = ['collected_at' => 'datetime'];
}
