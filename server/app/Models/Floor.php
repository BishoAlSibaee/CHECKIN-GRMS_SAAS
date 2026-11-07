<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\Suite;
use App\Models\Room;

class Floor extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'floors';
    public $with = ['suites','rooms'];

    public function building() {
      return $this->belongsTo(Building::class);
    }

    public function rooms(){
      return $this->hasMany(Room::class);
    }
    public function suites(){
      return $this->hasMany(Suite::class,'FloorId');
    }
}
