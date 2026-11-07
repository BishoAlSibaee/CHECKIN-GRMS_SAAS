<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Services\AuthenticaService;
use App\Services\SmsService;
use App\Support\PhoneNumber;
use App\Support\Tenant;
use Illuminate\Console\Command;

class SmsTest extends Command
{
    protected $signature = 'sms:test {hotel : id or slug of the hotel}
                            {mobile : the mobile number to send to, for example 0512345678}
                            {--whatsapp : send the code by WhatsApp (Authentica) instead of the SMS}';

    protected $description = 'Send a real test text to a mobile with the account of a hotel and show what the provider answered';

    public function handle(SmsService $sms, AuthenticaService $whatsapp)
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }
        $mobile = (string) $this->argument('mobile');
        $code = (string) random_int(100000, 999999);

        $result = Tenant::runAs($hotel, function () use ($sms, $whatsapp, $mobile, $code) {
          if ($this->option('whatsapp')) {
            return ['sent' => $whatsapp->sendOtpOrFail($code, $mobile), 'last' => null, 'to' => PhoneNumber::international($mobile)];
          }
          $answer = $sms->sendPasswordOrFail($mobile, $code);
          return ['sent' => $answer, 'last' => $sms->lastResponse(), 'to' => config('services.sms.number_format') === 'local' ? $mobile : PhoneNumber::digits($mobile)];
        });

        $this->line('Hotel: '.$hotel->name.' | to: '.$result['to'].' | '.($this->option('whatsapp') ? 'WhatsApp' : 'SMS').' | code: '.$code);
        if ($result['sent'] === null) {
          $this->error('Nothing was sent: the channel is off for this hotel, or it has no account (no token / key). See storage/logs/laravel.log.');
          return 1;
        }
        if ($result['last'] !== null) {
          $this->line('The provider answered HTTP '.$result['last']['status'].': '.$result['last']['body']);
          return $result['last']['status'] >= 200 && $result['last']['status'] < 300 ? 0 : 1;
        }
        $this->line('The provider answered: '.(is_string($result['sent']) ? substr($result['sent'], 0, 300) : json_encode($result['sent'])));
        return 0;
    }
}
