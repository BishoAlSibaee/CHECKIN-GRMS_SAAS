<?php

namespace App\Console\Commands;

use App\Facades\Firebase;
use App\Services\FirebaseDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class FirebaseLatency extends Command
{
    protected $signature = 'firebase:latency {--calls=6 : number of writes to time}';

    protected $description = 'Time the calls from this machine to the Firebase database (run it on the server to see what the application gets)';

    public function handle(FirebaseDatabase $database)
    {
        if (!$database->configured()) {
          $this->error('FIREBASE_DATABASE_URL is not set in .env');
          return 1;
        }
        $calls = max(2, (int) $this->option('calls'));
        $url = $database->url().'/_latency/'.Str::random(10).'.json';
        $times = [];

        for ($i = 0; $i < $calls; $i++) {
          $start = microtime(true);
          $response = Firebase::put($url, ['n' => $i]);
          $times[] = (int) round((microtime(true) - $start) * 1000);
          if (!$response->successful()) {
            $this->error('Call '.($i + 1).' failed: HTTP '.$response->status());
            return 1;
          }
        }
        Firebase::delete($url);

        $rest = array_slice($times, 1);
        $this->line('Database: '.$database->url());
        $this->line('Calls (ms): '.implode(', ', $times));
        $this->info('First call (opens the connection): '.$times[0].' ms');
        $this->info('Next calls (same connection), average: '.round(array_sum($rest) / count($rest)).' ms');
        $this->line('In the application every request starts with a new connection: expect the first call of a request to cost like the first one here, the others like the average.');
        return 0;
    }
}
