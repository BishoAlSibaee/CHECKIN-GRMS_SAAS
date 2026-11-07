<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\PmsCharge;
use App\Models\PmsOutbox;
use App\Services\Pms\PmsCharges;
use App\Services\Pms\PmsSender;
use App\Support\Tenant;
use Illuminate\Console\Command;

class PmsSend extends Command
{
    protected $signature = 'pms:send {hotel? : id or slug of one hotel (all the hotels when left out)}
                            {--retry : first put back the events and charges the PMS refused or that went to the review}';

    protected $description = 'Send the events that wait in the outbox to the PMS of the hotels (every minute by the scheduler; the queue sends them at once)';

    public function handle()
    {
        $query = Hotel::where('active', 1);
        if ($this->argument('hotel') !== null) {
          $query->where(function ($q) { $q->where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel')); });
        }
        $hotels = $query->get();
        if ($hotels->count() == 0) {
          $this->error('No such hotel.');
          return 1;
        }
        foreach ($hotels as $hotel) {
          Tenant::runAs($hotel, function () use ($hotel) {
            if ($this->option('retry')) {
              $count = PmsOutbox::whereIn('status', ['rejected', 'review'])->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'reason' => null]);
              $count += PmsCharge::whereIn('status', ['rejected', 'review'])->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'reason' => null]);
              $this->line($hotel->slug.': '.$count.' event(s) put back');
            }
            $handled = app(PmsSender::class)->deliver() + app(PmsCharges::class)->deliver();
            if ($handled > 0 || $this->option('retry')) {
              $this->line($hotel->slug.': '.$handled.' event(s) sent or tried');
            }
          });
        }
        return 0;
    }
}
