<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\HotelMetric;
use App\Services\MetricsCollector;
use Carbon\Carbon;
use Illuminate\Console\Command;

class MetricsCollect extends Command
{
    protected $signature = 'metrics:collect {hotel? : id or slug of one hotel}
                            {--date= : the day, YYYY-MM-DD (today of each hotel when left out)}
                            {--keep-days=400 : rows older than this are removed}';

    protected $description = 'Take the numbers of the hotels for the administration dashboard (one row for each hotel and day)';

    public function handle()
    {
        $query = Hotel::query();
        if ($this->argument('hotel') !== null) {
          $query->where(function ($q) { $q->where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel')); });
        }
        $hotels = $query->get();
        if ($hotels->count() == 0) {
          $this->error('No such hotel.');
          return 1;
        }
        foreach ($hotels as $hotel) {
          app(MetricsCollector::class)->collect($hotel, $this->option('date'));
        }
        HotelMetric::where('day', '<', Carbon::now()->subDays((int) $this->option('keep-days'))->toDateString())->delete();
        $this->info($hotels->count().' hotel(s) counted');
        return 0;
    }
}
