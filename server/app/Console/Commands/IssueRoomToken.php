<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\Room;
use App\Services\TokenService;
use App\Support\Tenant;
use Illuminate\Console\Command;

class IssueRoomToken extends Command
{
    protected $signature = 'room:token {hotel : id or slug of the hotel}
                            {room : id or number of the room}';

    protected $description = 'Give the tablet of a room a new pair of tokens by hand (the old ones stop working). Shown only once.';

    public function handle(TokenService $tokens)
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        $result = Tenant::runAs($hotel, function () use ($tokens) {
          $key = $this->argument('room');
          $device = Room::where('id', $key)->orWhere('RoomNumber', $key)->first();
          if ($device == null) {
            return null;
          }
          $pair = $tokens->issueRoomToken($device);
          $device->forceFill(['paired_at' => now()])->save();
          return [$device, $pair];
        });
        if ($result === null) {
          $this->error('No such room in this hotel.');
          return 1;
        }

        [$room, $pair] = $result;
        $this->info('Tokens for the room '.$room->RoomNumber.' (id '.$room->id.') of '.$hotel->name.':');
        $this->line('token:         '.$pair['token'].'   (works until '.$pair['expires_at'].')');
        $this->line('refresh_token: '.$pair['refresh_token'].'   (works until '.$pair['refresh_expires_at'].')');
        $this->line('The tablet sends the token in every request (my_token, or "Authorization: Bearer"), and swaps the refresh token for a new pair with refreshRoomToken.');
        $this->line('Normally a tablet pairs itself with the enrollment secret of the hotel (pairRoom): use this only to set one up by hand.');
        $this->line('This is the only time they are shown.');
        return 0;
    }
}
