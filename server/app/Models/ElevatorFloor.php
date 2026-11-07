<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ElevatorPermission;

class ElevatorFloor extends Model
{
    use HasFactory;
    public $table = 'elevator_floors';
    //protected $with = ['elevator_permissions'];
    
    public function elevator_permissions() {
      return $this->hasMany(ElevatorPermission::class,'permission_id');
    }
    
}
