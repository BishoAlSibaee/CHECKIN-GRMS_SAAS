<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

/**
 * The code of a room at the PMS <-> the room of GRMS. A code that is not here is refused (unknown_room): the code is never guessed.
 */
class PmsRoomMap extends Model
{
    use BelongsToHotel;
    public $table = 'pms_room_map';
    protected $guarded = [];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public static function roomFor(string $code): ?Room
    {
        $row = static::where('code', $code)->first();
        return $row ? Room::find($row->room_id) : null;
    }
}
