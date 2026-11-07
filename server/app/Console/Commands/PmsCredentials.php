<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\PmsCredential;
use Illuminate\Console\Command;

class PmsCredentials extends Command
{
    protected $signature = 'pms:credentials {hotel : id or slug of the hotel}
                            {--rotate : make new credentials (the old ones stop working at once)}
                            {--revoke : stop the credentials of the hotel}';

    protected $description = 'The credentials of the link of a hotel with its PMS (a key id and a secret for each direction). A secret is shown only when it is made.';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        if ($this->option('revoke')) {
          $count = PmsCredential::where('hotel_id', $hotel->id)->update(['active' => false]);
          $this->info($count.' credential(s) of '.$hotel->name.' stopped.');
          return 0;
        }

        $exists = PmsCredential::where('hotel_id', $hotel->id)->exists();
        if ($this->option('rotate') || !$exists) {
          foreach (['in' => 'the PMS signs what it sends to GRMS', 'out' => 'GRMS signs what it sends to the PMS'] as $direction => $what) {
            [$credential, $secret] = PmsCredential::issue($hotel, $direction);
            $this->line(strtoupper($direction).'  ('.$what.')');
            $this->line('  key id: '.$credential->key_id);
            $this->line('  secret: '.$secret);
          }
          $this->warn('Keep the secrets now: they are not shown again.');
          return 0;
        }

        foreach (PmsCredential::where('hotel_id', $hotel->id)->get() as $credential) {
          $this->line(strtoupper($credential->direction).'  '.$credential->key_id.'  '.($credential->active ? 'active' : 'stopped').'  last used: '.($credential->last_used_at ?: 'never'));
        }
        $this->line('Use --rotate for new credentials, --revoke to stop them.');
        return 0;
    }
}
