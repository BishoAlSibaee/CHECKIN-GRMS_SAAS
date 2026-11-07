<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Restaurantorder extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'restaurantorders';

    public function restaurantorderitems() {
      return $this->hasMany(Restaurantorderitem::class);
    }
}
