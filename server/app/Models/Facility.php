<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Facility extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'facilitys';

    public function facilityusers() {
      return $this->hasMany(Facilityuser::class);
    }
}
