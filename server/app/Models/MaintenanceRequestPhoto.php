<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;

class MaintenanceRequestPhoto extends Model
{
    use BelongsToHotel;
    public $table = 'maintenance_request_photos';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];
}
