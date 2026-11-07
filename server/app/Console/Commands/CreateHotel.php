<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Rules\FirebasePrefix;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateHotel extends Command
{
    protected $signature = 'hotel:create
                            {name : the name of the hotel}
                            {--slug= : short unique name used in the X-Hotel header, default is made from the name}
                            {--domain= : the host name the hotel apps use, for example grand.example.com}
                            {--base-url= : the public address of the hotel, default is https://<domain>}
                            {--firebase-prefix= : the one node of the hotel in Firebase, default is the slug}
                            {--country=SA : two letter country code}
                            {--timezone=Asia/Riyadh : the timezone of the hotel}';

    protected $description = 'Add a hotel';

    public function handle()
    {
        $result = app(\App\Services\HotelProvisioner::class)->create([
          'name' => $this->argument('name'), 'slug' => $this->option('slug'), 'domain' => $this->option('domain'), 'base_url' => $this->option('base-url'),
          'firebase_prefix' => $this->option('firebase-prefix'), 'country' => $this->option('country'), 'timezone' => $this->option('timezone'),
        ]);
        if (isset($result['errors'])) {
          foreach ($result['errors'] as $error) {
            $this->error($error);
          }
          return 1;
        }

        $hotel = $result['hotel'];
        $projectPassword = $result['project_password'];
        $this->info('Hotel '.$hotel->id.' created: '.$hotel->name);
        $this->line('  slug (X-Hotel header): '.$hotel->slug);
        $this->line('  domain: '.($hotel->domain ?: '-'));
        $this->line('  firebase path: '.$hotel->firebase_prefix);
        $this->line('  project password (shown once, change it later): '.$projectPassword);
        $this->line('  enrollment secret for tablets and control devices (shown once, php artisan hotel:enrollment changes it): '.$result['enrollment_secret']);
        return 0;
    }
}
