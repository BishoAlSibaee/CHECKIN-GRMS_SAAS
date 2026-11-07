<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToHotel;

/**
 * The setting of the link of a hotel with its PMS: the protocol and the mode of each flow (docs/pms-contract.md, sections 8 and 9).
 */
class PmsSetting extends Model
{
    use BelongsToHotel;
    public $table = 'pms_settings';
    protected $guarded = [];

    const FLOWS = ['reservations', 'stays', 'housekeeping', 'charges'];
    const MODES = ['off', 'shadow', 'live'];
    const PROTOCOLS = ['legacy', 'v1'];

    // the setting of the active hotel (a hotel that was never set up is legacy and everything is off)
    public static function current(): PmsSetting
    {
        return static::first() ?: new static(['protocol' => 'legacy', 'reservations' => 'off', 'stays' => 'off', 'housekeeping' => 'off', 'charges' => 'off']);
    }

    public function mode(string $flow): string
    {
        return $this->protocol === 'v1' ? (string) $this->{$flow} : 'off';
    }

    // the hotel is linked to a PMS: reservations arrive from it
    public function isLinked(): bool
    {
        return $this->protocol === 'v1' && $this->reservations === 'live';
    }
}
