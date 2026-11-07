<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\ControllerWatch;
use Illuminate\Console\Command;

class ControllersCheck extends Command
{
    protected $signature = 'controllers:check {hotel? : id or slug of one hotel}';

    protected $description = 'Look at the control devices of the hotels and push the installers when one is stopped or in trouble';

    public function handle()
    {
        $query = Hotel::query();
        if ($this->argument('hotel') !== null) {
          $query->where(function ($q) { $q->where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel')); });
        }
        $sent = 0;
        foreach ($query->get() as $hotel) {
          $sent += app(ControllerWatch::class)->check($hotel);
        }
        $this->info($sent.' push(es) asked for');
        return 0;
    }
}
