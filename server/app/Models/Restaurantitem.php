<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Restaurantitem extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'restaurantitems';

    public function restaurantmenu () {
      return $this->belongsTo(Restaurantmenue::class, 'restaurantmenue_id');
    }
}
