<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

/**
 * The code a PMS uses for an item of a menu (the code is opaque: GRMS only passes it on).
 */
class PmsItemMap extends Model
{
    use BelongsToHotel;
    public $table = 'pms_item_map';
    protected $guarded = [];
}
