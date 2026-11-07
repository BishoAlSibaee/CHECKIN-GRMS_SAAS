<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('tokens:prune')->daily();
        // the reservations made for a later day become active at the check-in time of their hotel
        $schedule->command('bookings:activate')->everyMinute()->withoutOverlapping();
        // what waits in the outbox of the PMS link (the queue sends it at once; this is for the delays that have passed)
        $schedule->command('pms:send')->everyMinute()->withoutOverlapping();
        // the comparison of the two systems, once a day after 03:00 of each hotel
        $schedule->command('pms:reconcile --due')->hourly();
        // the control devices of the hotels: the installers are pushed when one stops or is in trouble
        $schedule->command('controllers:check')->everyMinute()->withoutOverlapping();
        // the numbers of the hotels for the administration dashboard
        $schedule->command('metrics:collect')->hourly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
