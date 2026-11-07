<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\BelongsToHotel;

class Serviceemployee extends Model
{
    use HasFactory, BelongsToHotel, HasApiTokens;
    public $table = 'serviceemployees';
    protected $hidden = ['password','created_at','updated_at'];
}
