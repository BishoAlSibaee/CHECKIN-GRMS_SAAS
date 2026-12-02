<?php

namespace App\Models;

use App\Models\Concerns\BelongsToHotel;
use Illuminate\Database\Eloquent\Model;

/** A fault a hotel reports to the maintenance team of the platform (docs/maintenance.md). */
class MaintenanceRequest extends Model
{
    use BelongsToHotel;
    public $table = 'maintenance_requests';
    protected $guarded = [];
    protected $casts = ['closed_at' => 'datetime'];

    public const UNDER_STUDY = 'under_study';
    public const ASSIGNED = 'assigned';
    public const IN_PROGRESS = 'in_progress';
    public const NEEDS_PARTS = 'needs_parts';
    public const DONE = 'done';
    public const CANCELLED = 'cancelled';
    public const REOPENED = 'reopened';

    public const STATUSES = [self::UNDER_STUDY, self::ASSIGNED, self::IN_PROGRESS, self::NEEDS_PARTS, self::DONE, self::CANCELLED, self::REOPENED];
    // the states in which the request is still being handled
    public const OPEN = [self::UNDER_STUDY, self::ASSIGNED, self::IN_PROGRESS, self::NEEDS_PARTS, self::REOPENED];

    public function events()
    {
        return $this->hasMany(MaintenanceRequestEvent::class, 'request_id')->orderBy('id');
    }

    public function photos()
    {
        return $this->hasMany(MaintenanceRequestPhoto::class, 'request_id')->orderBy('id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }
}
