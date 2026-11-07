<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\Floor;
use App\Models\Elevator;
use App\Models\Parking;

class Building extends Model
{
    use HasFactory, BelongsToHotel;
    public $table='buildings';
    public $with = ['floors','elevators','parkings'];

    public function floors() {
      return $this->hasMany(Floor::class);
    }
    
    public function elevators() {
      return $this->hasMany(Elevator::class);
    }
    
    public function parkings() {
      return $this->hasMany(Parking::class);
    }
}
