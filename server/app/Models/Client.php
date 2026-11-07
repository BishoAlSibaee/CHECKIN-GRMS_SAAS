<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

class Client extends Model
{
    use HasFactory, BelongsToHotel;
    public $table = 'clients';
    public $attributes = [
        'Email' => 'no'
    ];
}
