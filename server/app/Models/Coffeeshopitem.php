<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Coffeeshopitem extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'coffeeshopitems';

    public function coffeeshopmenue() {
      return $this->belongsTo(Coffeeshopmenue::class);
    }

}
