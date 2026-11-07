<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;
use Laravel\Sanctum\HasApiTokens;

class Room extends Model
{
    use HasFactory, BelongsToHotel, HasApiTokens;
    public $table='rooms';
    // the push token of the tablet is for the server, no app needs it
    protected $hidden = ['token'];

    protected static function booted()
    {
        // how the room is now, for the PMS (housekeeping): only when the link of the hotel with a PMS is on
        static::saved(function ($room) {
          if ($room->wasChanged('roomStatus')) {
            app(\App\Services\Pms\PmsOutboxService::class)->roomStatusChanged($room);
          }
        });
    }

    public function floor() {
      return $this->belongsTo(Floor::class);
    }

    public function bookings() {
      return $this->belongsToMany(Booking::class, 'booking_rooms', 'room_id', 'booking_id');
    }

    public function suites() {
      return $this->belongsToMany(Suite::class, 'suite_rooms', 'room_id', 'suite_id');
    }

    public function serverdevices() {
      return $this->belongsToMany(Serverdevice::class, 'serverdevice_rooms', 'room_id', 'serverdevice_id');
    }
}

