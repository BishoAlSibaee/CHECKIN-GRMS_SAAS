<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\ElevatorPermissions;
use App\Models\Building;

class Parking extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'parkings';
    public $timestamps = false;
    protected $fillable = ['number' , 'building_id', 'capacity'];
    
    public function building() {
      return $this->belongsTo(Building::class);
    }

}
