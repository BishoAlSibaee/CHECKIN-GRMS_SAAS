<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\Serverdevice;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Console\Command;

class IssueDeviceToken extends Command
{
    protected $signature = 'device:token {hotel : id or slug of the hotel}
                            {device : id or name of the control device}';

    protected $description = 'Give a control device a new pair of tokens by hand (the old ones stop working). Shown only once.';

    public function handle(TokenService $tokens)
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        $result = Tenant::runAs($hotel, function () use ($tokens) {
          $key = $this->argument('device');
          $device = Serverdevice::where('id', $key)->orWhere('name', $key)->first();
          if ($device == null) {
            return null;
          }
          $pair = $tokens->issueDeviceToken($device);
          $device->forceFill(['paired_at' => now()])->save();
          return [$device, $pair];
        });
        if ($result === null) {
          $this->error('No such control device in this hotel.');
          return 1;
        }

        [$device, $pair] = $result;
        $this->info('Tokens for the control device '.$device->name.' (id '.$device->id.') of '.$hotel->name.':');
        $this->line('token:         '.$pair['token'].'   (works until '.$pair['expires_at'].')');
        $this->line('refresh_token: '.$pair['refresh_token'].'   (works until '.$pair['refresh_expires_at'].')');
        $this->line('The device sends the token in every request (my_token, or "Authorization: Bearer"), and swaps the refresh token for a new pair with refreshControlDeviceToken.');
        $this->line('Normally a device pairs itself with the enrollment secret of the hotel (pairControlDevice): use this only to set one up by hand.');
        $this->line('This is the only time they are shown.');
        return 0;
    }
}
