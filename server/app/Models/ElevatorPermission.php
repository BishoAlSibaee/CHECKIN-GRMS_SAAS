<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Elevator;

class ElevatorPermission extends Model
{
    use HasFactory;
    public $table = 'elevator_permissions';
    public $timestamps = false;
    protected $fillable = ['id_elevator','permission'];
    //protected $with = ['elevator_floor'];
    
    public function elevator_floor() {
      return $this->belongsTo(ElevatorFloor::class,'permission_id');
    }
    
}
