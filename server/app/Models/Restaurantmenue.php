<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Restaurantmenue extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'restaurantmenues';

    public function restaurantitems() {
      return $this->hasMany(Restaurantitem::class);
    }
}
