<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Serviceorder extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'serviceorders';
}
