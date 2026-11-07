<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

/**
 * The last version of a reservation, a room or a guest that was applied. It is kept also for an entity GRMS did not know: a cancellation of
 * version 2 that arrives before the creation of version 1 makes the late creation stale.
 */
class PmsEntityVersion extends Model
{
    use BelongsToHotel;
    public $table = 'pms_entity_versions';
    protected $guarded = [];
}
