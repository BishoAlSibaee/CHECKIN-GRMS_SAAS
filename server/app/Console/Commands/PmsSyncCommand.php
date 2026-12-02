<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\Pms\PmsSync;
use App\Support\Tenant;
use Illuminate\Console\Command;

class PmsSyncCommand extends Command
{
    protected $signature = 'pms:sync {hotel : id or slug of the hotel}
                            {--days=60 : how many days of upcoming reservations to bring}
                            {--send-codes : also send the code of the guests who are in the house now (they get none by default)}
                            {--dry-run : only the report, change nothing}';

    protected $description = 'The first synchronisation of a hotel whose PMS already works: its rooms, its reservations and its revenue codes (docs/pms-contract.md, section 8b). It can be run again.';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }
        try {
          $report = Tenant::runAs($hotel, function () {
            return app(PmsSync::class)->run((bool) $this->option('dry-run'), (int) $this->option('days'), (bool) $this->option('send-codes'));
          });
        } catch (\Throwable $e) {
          $this->error($e->getMessage());
          return 1;
        }
        $this->line($hotel->name.($report['dry'] ? ' (report only: nothing was changed)' : ''));
        $this->line('Rooms: '.$report['rooms']['linked'].' linked, '.$report['rooms']['already'].' already linked, '.count($report['rooms']['unmapped']).' to link by the manager'.(count($report['rooms']['unmapped']) ? ' ('.implode(', ', $report['rooms']['unmapped']).')' : ''));
        $this->line('Suites: '.$report['suites']['linked'].' linked, '.$report['suites']['already'].' already linked');
        foreach ($report['suites']['problems'] as $problem) {
          $this->line('  '.$problem);
        }
        $r = $report['reservations'];
        $this->line('Reservations: '.$r['total'].' seen, '.$r['accepted'].' events accepted, '.$r['stale'].' already up to date');
        foreach ($r['rejected'] as $reason => $count) {
          $this->line('  refused '.$count.' event(s): '.$reason);
        }
        $this->line('Revenue codes: '.$report['revenue_codes']);
        $states = $report['room_states'];
        $this->line('Room states for the PMS (housekeeping flow '.$states['flow'].'): '.$states['sent'].($report['dry'] ? ' would be sent' : ' sent').', '.$states['occupied_skipped'].' occupied (told by the stays), '.$states['unlinked'].' rooms not linked');
        return 0;
    }
}
