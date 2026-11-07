<?php

namespace App\Console\Commands;

use App\Http\Controllers\Activations;
use App\Models\Booking;
use App\Models\Hotel;
use App\Support\Tenant;
use Illuminate\Console\Command;

class ActivateBookings extends Command
{
    protected $signature = 'bookings:activate';

    protected $description = 'Activate the upcoming reservations whose check-in time has come (in the time zone of each hotel)';

    public function handle()
    {
        $done = 0;
        foreach (Hotel::where('active', 1)->get() as $hotel) {
          Tenant::runAs($hotel, function () use (&$done) {
            foreach (Booking::where('Status', Booking::UPCOMING)->get() as $booking) {
              if ($booking->activatesAt()->isFuture()) {
                continue;
              }
              // a reservation that is over was never taken: leave it
              if (!$booking->isUpcoming()) {
                continue;
              }
              $result = app(Activations::class)->activate($booking);
              if ($result['result'] == 'success') {
                $done++;
              }
            }
          });
        }
        $this->info($done.' reservation(s) activated');
        return 0;
    }
}
