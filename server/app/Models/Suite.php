<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\Concerns\SyncsRoomList;

class Suite extends Model
{
    use HasFactory, SyncsRoomList, BelongsToHotel;
    protected $roomListColumn = 'RoomsId';
    public $table = 'suites';
    public function rooms() {
      return $this->belongsToMany(Room::class, 'suite_rooms', 'suite_id', 'room_id');
    }
}
