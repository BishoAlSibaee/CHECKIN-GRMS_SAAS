<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\BelongsToHotel;
use Illuminate\Support\Facades\Hash;

class Facilityuser extends Model
{
    use HasFactory, BelongsToHotel, HasApiTokens;
    public $table = 'facilityusers';
    protected $hidden = ['Password'];

    // always store the password hashed
    public function setPasswordAttribute($value) {
      $this->attributes['Password'] = strpos($value,'$2y$') === 0 ? $value : Hash::make($value);
    }

    public function checkPassword($plain) {
      $stored = (string) $this->attributes['Password'];
      if (strpos($stored,'$2y$') === 0) {
        return Hash::check($plain,$stored);
      }
      // password saved before hashing was introduced: accept it once and hash it
      if (hash_equals($stored,(string) $plain)) {
        $this->Password = $plain;
        $this->save();
        return true;
      }
      return false;
    }

    public function facility() {
      return $this->belongsTo(Facility::class);
    }
}
