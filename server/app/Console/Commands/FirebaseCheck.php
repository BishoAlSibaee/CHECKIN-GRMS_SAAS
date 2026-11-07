<?php

namespace App\Console\Commands;

use App\Facades\Firebase;
use App\Services\FirebaseDatabase;
use App\Services\GoogleServiceAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FirebaseCheck extends Command
{
    protected $signature = 'firebase:check';

    protected $description = 'Check that the server can use the Firebase database with its service account and that the database is closed to everybody else';

    public function handle(FirebaseDatabase $database, GoogleServiceAccount $account)
    {
        $failed = false;

        $url = $database->url();
        if (!$database->configured()) {
          $this->error('FIREBASE_DATABASE_URL is not set in .env');
          return 1;
        }
        $this->line('Database: '.$url);

        if (!$account->configured()) {
          $this->error('No service account file: check FIREBASE_CREDENTIALS_FILE in .env (a path relative to storage/app).');
          return 1;
        }
        $this->line('Service account project: '.$account->projectId());

        // 1. the server can write, read and delete with its key
        $probe = '_check/'.Str::random(12);
        $written = Firebase::put($url.'/'.$probe.'.json', ['time' => now()->toIso8601String()]);
        $read = Firebase::get($url.'/'.$probe.'.json');
        $deleted = Firebase::delete($url.'/'.$probe.'.json');
        if ($written->successful() && $read->successful() && $deleted->successful() && $read->json('time') !== null) {
          $this->info('OK   the server can write, read and delete with its service account');
        }
        else {
          $failed = true;
          $this->error('FAIL the server could not use the database with its service account (write '.$written->status().', read '.$read->status().', delete '.$deleted->status().')');
          $this->line('     The service account must belong to the Firebase project of this database.');
        }

        // 2. a stranger without a key gets nothing (only the key names are asked, no data)
        $stranger = Http::timeout(15)->get($url.'/.json', ['shallow' => 'true']);
        if (in_array($stranger->status(), [401, 403])) {
          $this->info('OK   the database refuses a request without a key (HTTP '.$stranger->status().')');
        }
        else {
          $failed = true;
          $this->error('FAIL the database answered a request without a key (HTTP '.$stranger->status().'): its rules are open, set them to {".read": false, ".write": false}');
        }

        return $failed ? 1 : 0;
    }
}
