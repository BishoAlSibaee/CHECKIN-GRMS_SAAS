<?php

namespace App\Models\Concerns;

use App\Models\Scopes\HotelScope;
use App\Support\Tenant;

/**
 * A model whose rows belong to one hotel. While a hotel is active (see
 * App\Support\Tenant) queries only see the rows of that hotel and new rows
 * are created for it.
 */
trait BelongsToHotel
{
    protected static function bootBelongsToHotel()
    {
        static::addGlobalScope(new HotelScope);

        static::creating(function ($model) {
          if (Tenant::check()) {
            $model->{$model->getHotelColumn()} = Tenant::id();
          }
        });
    }

    public function getHotelColumn()
    {
        return Tenant::columnFor($this->getTable());
    }

    // rows of one specific hotel, whatever the current hotel is
    public function scopeForHotel($query, $hotelId)
    {
        return $query->withoutGlobalScope(HotelScope::class)
                     ->where($this->qualifyColumn($this->getHotelColumn()), $hotelId);
    }

    // rows of every hotel
    public function scopeAllHotels($query)
    {
        return $query->withoutGlobalScope(HotelScope::class);
    }
}
