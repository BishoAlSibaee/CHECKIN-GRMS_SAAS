<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Laundryitem extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'laundryitems';
}
