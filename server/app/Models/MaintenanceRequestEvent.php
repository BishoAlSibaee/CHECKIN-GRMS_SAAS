<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRequestEvent extends Model
{
    use BelongsToHotel;
    public $table = 'maintenance_request_events';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];
}
