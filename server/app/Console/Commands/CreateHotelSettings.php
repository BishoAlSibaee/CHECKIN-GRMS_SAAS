<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\Projectsvariable;
use Illuminate\Console\Command;

class CreateHotelSettings extends Command
{
    protected $signature = 'hotel:settings {hotel : id or slug of the hotel}';

    protected $description = 'Create the default settings row of a hotel that has none (hotel:create does it already)';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }
        if (Projectsvariable::forHotel($hotel->id)->exists()) {
          $this->line('Hotel '.$hotel->id.' already has its settings.');
          return 0;
        }
        $password = $hotel->createDefaultSettings();
        $this->info('Settings created for hotel '.$hotel->id.': '.$hotel->name);
        $this->line('  project password (shown once, change it later): '.$password);
        return 0;
    }
}
