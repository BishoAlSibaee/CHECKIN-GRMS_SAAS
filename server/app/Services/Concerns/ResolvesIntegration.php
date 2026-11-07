<?php

namespace App\Services\Concerns;

use App\Models\Hotel;
use App\Models\HotelIntegration;
use App\Support\Tenant;

/**
 * Finds the account a service should use: the one saved for the hotel if there is
 * one, otherwise the account of the whole installation (config/services.php).
 */
trait ResolvesIntegration
{
    protected $hotel = null;

    // the same service for another hotel (the default is the hotel of the request)
    public function forHotel(?Hotel $hotel): self
    {
        $copy = clone $this;
        $copy->hotel = $hotel;
        return $copy;
    }

    protected function currentHotel(): ?Hotel
    {
        return $this->hotel ?: Tenant::hotel();
    }

    protected function setting(string $column, string $configKey)
    {
        $hotel = $this->currentHotel();
        if ($hotel) {
          $integration = HotelIntegration::where('hotel_id', $hotel->id)->first();
          $value = $integration ? $integration->{$column} : null;
          if ($value !== null && $value !== '') {
            return $value;
          }
        }
        return config($configKey);
    }

    // false when the hotel turned this channel off (a hotel with nothing saved has every channel on)
    protected function enabled(string $column): bool
    {
        $hotel = $this->currentHotel();
        if ($hotel) {
          $integration = HotelIntegration::where('hotel_id', $hotel->id)->first();
          if ($integration && $integration->{$column} === false) {
            return false;
          }
        }
        return true;
    }
}
