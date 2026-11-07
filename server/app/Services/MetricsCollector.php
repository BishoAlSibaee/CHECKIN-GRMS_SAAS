<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\HotelMetric;
use App\Models\PmsCharge;
use App\Models\PmsDifference;
use App\Models\PmsEvent;
use App\Models\PmsOutbox;
use App\Models\Restaurantorder;
use App\Models\Room;
use App\Models\Serviceorder;
use App\Support\Tenant;
use Carbon\Carbon;

/**
 * The numbers of the administration dashboard: one row for each hotel and day (hotel_metrics_daily). It is run every hour for today and writes the same
 * row again (what happened today so far, and how the hotel is now), so a day that is over keeps its last numbers.
 */
class MetricsCollector
{
    public function collect(Hotel $hotel, ?string $day = null): HotelMetric
    {
        $zone = $hotel->timezone ?: config('app.timezone');
        $day = $day ?: Carbon::now($zone)->toDateString();

        $numbers = Tenant::runAs($hotel, function () use ($day) {
          // created_at is kept in the time of the server: the day of the hotel starts and ends at the offset of its time zone
          $from = Carbon::parse($day.' 00:00:00', $this->zone())->setTimezone(config('app.timezone'));
          $to = $from->copy()->addDay();
          $today = function ($query, string $column = 'created_at') use ($from, $to) {
            return $query->where($column, '>=', $from)->where($column, '<', $to);
          };

          return [
            'rooms_total' => Room::count(),
            'rooms_occupied' => Room::where('roomStatus', 2)->count(),
            'rooms_out_of_service' => Room::where('roomStatus', 4)->count(),
            'tablets_online' => Room::where('online', 1)->count(),
            'stays_active' => Booking::where('Status', Booking::ACTIVE)->count(),
            'reservations_created' => $today(Booking::query())->count(),
            'service_orders' => $today(Serviceorder::query())->count(),
            'restaurant_orders' => $today(Restaurantorder::query())->count(),
            'pms_events_accepted' => $today(PmsEvent::whereIn('status', ['accepted', 'shadow']), 'received_at')->count(),
            'pms_events_rejected' => $today(PmsEvent::whereIn('status', ['rejected', 'dismissed']), 'received_at')->count(),
            'pms_out_sent' => $today(PmsOutbox::where('status', 'sent'), 'sent_at')->count(),
            'pms_charges_posted' => $today(PmsCharge::where('status', 'posted'), 'posted_at')->count(),
            'pms_out_waiting' => PmsOutbox::where('status', 'pending')->count() + PmsCharge::whereIn('status', ['pending', 'void_pending'])->count(),
            'pms_review_open' => PmsEvent::where('status', 'rejected')->count() + PmsOutbox::whereIn('status', ['rejected', 'review'])->count()
              + PmsCharge::whereIn('status', ['rejected', 'review'])->count() + PmsDifference::where('resolved', false)->count(),
          ];
        });

        return HotelMetric::updateOrCreate(['hotel_id' => $hotel->id, 'day' => $day], $numbers + ['collected_at' => now()]);
    }

    private function zone(): string
    {
        return optional(Tenant::hotel())->timezone ?: config('app.timezone');
    }
}
