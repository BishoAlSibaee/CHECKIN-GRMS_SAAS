<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use App\Models\Concerns\SyncsRoomList;
use Laravel\Sanctum\HasApiTokens;

class Serverdevice extends Model
{
    use HasFactory, SyncsRoomList, BelongsToHotel, HasApiTokens;
    protected $roomListColumn = 'roomsIds';
    public $table = 'serverdevices';
    public $timestamps = false;
    public function rooms() {
      return $this->belongsToMany(Room::class, 'serverdevice_rooms', 'serverdevice_id', 'room_id');
    }

    // a control device works on the rooms of its list, or on all of them
    public function allowsRoom(int $roomId): bool
    {
        if ($this->roomsIds === 'all') {
          return true;
        }
        return $this->rooms()->where('rooms.id', $roomId)->exists();
    }
}
