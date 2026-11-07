<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Coffeeshopmenue extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'coffeeshopmenues';

    public function coffeeshopitems() {
      return $this->hasMany(Coffeeshopitem::class);
    }
}
