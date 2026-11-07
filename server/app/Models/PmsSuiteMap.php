<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

/**
 * The id of a suite at the PMS <-> the suite of GRMS. A suite that is not here is refused (unknown_suite).
 */
class PmsSuiteMap extends Model
{
    use BelongsToHotel;
    public $table = 'pms_suite_map';
    protected $guarded = [];

    public static function suiteFor(string $code): ?Suite
    {
        $row = static::where('code', $code)->first();
        return $row ? Suite::find($row->suite_id) : null;
    }
}
