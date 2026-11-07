<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class RoomMove extends Model
{
    use BelongsToHotel;
    public $table = 'room_moves';
    protected $guarded = [];
}
