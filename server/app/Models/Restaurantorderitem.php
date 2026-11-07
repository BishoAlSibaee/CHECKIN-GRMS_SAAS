<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Restaurantorderitem extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'restaurantorderitems';

    public function restaurantorder () {
      return $this->belongsTo(Restaurantorder::class);
    }
}
