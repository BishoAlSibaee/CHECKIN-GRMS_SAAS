<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\PmsSetting;
use App\Support\Tenant;
use Illuminate\Console\Command;

class PmsMode extends Command
{
    protected $signature = 'pms:mode {hotel : id or slug of the hotel}
                            {--protocol= : legacy (the first link) or v1 (the contract)}
                            {--pms-id= : the id of the hotel at the PMS (hotel.pms_id of its messages)}
                            {--base-url= : where GRMS sends its events: https://<pms>/api/grms/v1}
                            {--currency= : the currency of the charges (SAR)}
                            {--tax-included= : 1 when the prices GRMS sends include the tax, 0 when they do not}
                            {--reservations= : off, shadow or live}
                            {--stays= : off, shadow or live}
                            {--housekeeping= : off, shadow or live}
                            {--charges= : off, shadow or live}';

    protected $description = 'Show or change the link of a hotel with its PMS: the protocol and the mode of each flow (docs/pms-contract.md, sections 8 and 9)';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        $changes = [];
        if ($this->option('protocol') !== null) {
          $changes['protocol'] = (string) $this->option('protocol');
          if (!in_array($changes['protocol'], PmsSetting::PROTOCOLS, true)) {
            $this->error('The protocol is legacy or v1.');
            return 1;
          }
        }
        if ($this->option('pms-id') !== null) {
          $changes['pms_hotel_id'] = (string) $this->option('pms-id');
        }
        if ($this->option('base-url') !== null) {
          $changes['pms_base_url'] = (string) $this->option('base-url');
        }
        if ($this->option('currency') !== null) {
          $changes['currency'] = strtoupper(substr((string) $this->option('currency'), 0, 3));
        }
        if ($this->option('tax-included') !== null) {
          $changes['prices_include_tax'] = (bool) (int) $this->option('tax-included');
        }
        foreach (PmsSetting::FLOWS as $flow) {
          if ($this->option($flow) !== null) {
            if (!in_array($this->option($flow), PmsSetting::MODES, true)) {
              $this->error('The mode of '.$flow.' is off, shadow or live.');
              return 1;
            }
            $changes[$flow] = $this->option($flow);
          }
        }

        $setting = Tenant::runAs($hotel, function () use ($changes, $hotel) {
          $setting = PmsSetting::first();
          if ($setting == null) {
            $setting = PmsSetting::create(['hotel_id' => $hotel->id]);
          }
          if (count($changes) > 0) {
            $setting->update($changes);
          }
          return $setting->fresh();
        });

        $this->line($hotel->name.': protocol '.$setting->protocol.', PMS hotel id '.($setting->pms_hotel_id ?: '-').', sends to '.($setting->pms_base_url ?: '-').', currency '.$setting->currency);
        foreach (PmsSetting::FLOWS as $flow) {
          $this->line('  '.str_pad($flow, 13).$setting->{$flow});
        }
        return 0;
    }
}
