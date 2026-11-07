<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use Illuminate\Console\Command;

class HotelEnrollment extends Command
{
    protected $signature = 'hotel:enrollment {hotel : id or slug of the hotel}';

    protected $description = 'Make a new enrollment secret for a hotel (the installers type it into a new tablet or control device). Shown only once.';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }
        $this->info('Enrollment secret of '.$hotel->name.':');
        $this->line($hotel->newEnrollmentSecret());
        $this->line('Devices that are paired already keep working. This is the only time it is shown.');
        return 0;
    }
}
