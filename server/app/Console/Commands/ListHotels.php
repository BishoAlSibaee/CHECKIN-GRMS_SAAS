<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use Illuminate\Console\Command;

class ListHotels extends Command
{
    protected $signature = 'hotel:list';

    protected $description = 'Show the hotels';

    public function handle()
    {
        $rows = Hotel::orderBy('id')->get()->map(function ($hotel) {
          return [$hotel->id, $hotel->name, $hotel->slug, $hotel->domain ?: '-', $hotel->firebase_prefix, $hotel->country, $hotel->active ? 'yes' : 'no'];
        });
        $this->table(['id', 'name', 'slug', 'domain', 'firebase path', 'country', 'active'], $rows);
        return 0;
    }
}
