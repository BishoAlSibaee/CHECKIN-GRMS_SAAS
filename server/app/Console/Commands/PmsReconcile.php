<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\PmsSetting;
use App\Services\Pms\PmsClient;
use App\Services\Pms\PmsReconciler;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PmsReconcile extends Command
{
    protected $signature = 'pms:reconcile {hotel? : id or slug of one hotel}
                            {--date= : the day to compare, YYYY-MM-DD (today of the hotel when left out)}
                            {--due : only the hotels where it is 03:00 or later and the comparison of today was not made yet (the scheduler uses this every hour)}';

    protected $description = 'Compare the reservations in house and the charges posted on a day with what the PMS says and write the differences (docs/pms-contract.md, section 7). Nothing is corrected.';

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
        $exit = 0;
        foreach ($hotels as $hotel) {
          Tenant::runAs($hotel, function () use ($hotel, &$exit) {
            $setting = PmsSetting::current();
            if ($setting->protocol !== 'v1' || !$setting->pms_base_url) {
              return;
            }
            $zone = $hotel->timezone ?: config('app.timezone');
            $today = Carbon::now($zone);
            if ($this->option('due')) {
              $liveSomewhere = $setting->reservations === 'live' || $setting->charges === 'live';
              $done = $setting->last_reconciled_on && Carbon::parse($setting->last_reconciled_on)->toDateString() === $today->toDateString();
              if (!$liveSomewhere || $today->hour < 3 || $done) {
                return;
              }
            }
            $day = $this->option('date') ?: $today->toDateString();
            try {
              $theirs = app(PmsClient::class)->get('reconcile', ['date' => $day]);
              $count = app(PmsReconciler::class)->compare($day, $theirs);
              $setting->update(['last_reconciled_on' => $today->toDateString()]);
              $this->line($hotel->slug.' '.$day.': '.$count.' difference(s)');
            } catch (\Throwable $e) {
              $this->error($hotel->slug.': '.$e->getMessage());
              $exit = 1;
            }
          });
        }
        return $exit;
    }
}
