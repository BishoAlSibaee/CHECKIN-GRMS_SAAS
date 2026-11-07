<?php

namespace App\Console\Commands;

use App\Services\FcmService;
use Illuminate\Console\Command;

class PushTest extends Command
{
    protected $signature = 'push:test {token : the FCM registration token of the device}
                            {--title=GRMS test : title of the notification}
                            {--message=Push test : text of the notification}
                            {--data-only : send only data (what the room tablets get), no notification}
                            {--normal : normal priority, to compare with the default (high)}
                            {--ttl= : seconds the message is kept for a device that is off}';

    protected $description = 'Send one test push to a device and show the answer of Firebase';

    public function handle(FcmService $fcm)
    {
        if (!$fcm->configured()) {
          $this->error('No Firebase service account: check FIREBASE_CREDENTIALS_FILE in .env (path relative to storage/app).');
          return 1;
        }

        $data = ['title' => $this->option('title'), 'message' => $this->option('message')];
        $notification = $this->option('data-only') ? null : ['title' => $this->option('title'), 'body' => $this->option('message')];
        $options = ['priority' => $this->option('normal') ? 'normal' : 'high'];
        if ($this->option('ttl')) {
          $options['ttl'] = (int) $this->option('ttl');
        }

        $answer = $fcm->send($this->argument('token'), $data, $notification, $options);

        $this->line('project: '.$fcm->projectId().', priority: '.$options['priority'].($notification ? ', with notification' : ', data only'));
        if ($answer['success'] == 1) {
          $this->info('Accepted by Firebase: '.$answer['results'][0]['message_id']);
          $this->line('(this does not prove the phone showed it, look at the phone)');
          return 0;
        }
        $this->error('Refused: '.$answer['results'][0]['error']);
        return 1;
    }
}
