<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * Sanctum's token with an end date and the hotel it belongs to.
 */
class PersonalAccessToken extends SanctumToken
{
    protected $fillable = [
      'name',
      'token',
      'abilities',
      'expires_at',
      'hotel_id',
      'rotated_at',
    ];

    protected $casts = [
      'abilities' => 'json',
      'last_used_at' => 'datetime',
      'expires_at' => 'datetime',
      'rotated_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
