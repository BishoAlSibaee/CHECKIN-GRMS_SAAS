<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\BelongsToHotel;

class Projectsvariable extends Model
{
    use HasFactory, BelongsToHotel, HasApiTokens;
    public $table='projectsvariables';
    protected $hidden = ['projectPassword','TuyaClientSecret','created_at','updated_at'];
}
