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
    // the text about the hotel for the assistant is read through its own route (getAssistantSettings), not with the variables every app loads
    protected $hidden = ['projectPassword','TuyaClientSecret','AssistantInfo','created_at','updated_at'];
}
