<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Elevator extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'elevators';
    public $timestamps = false;
    protected $fillable = ['number' , 'buildingName', 'buildingNumber', 'building_id'];
    protected $with = ['elevator_permissions'];
    
    public function elevator_permissions() {
      return $this->hasMany(ElevatorPermission::class);
    }

}
