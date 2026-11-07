<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\HotelIntegration;
use Illuminate\Console\Command;

class SetHotelIntegration extends Command
{
    protected $signature = 'hotel:integration {hotel : id or slug of the hotel}
                            {--sms= : on or off, the SMS to the guest}
                            {--otp= : on or off, the one time code by WhatsApp (Authentica)}
                            {--sms-url= : address of the SMS provider}
                            {--sms-sender= : the name the guest sees as sender}
                            {--sms-template= : text of the message, the words hotel and password between braces are replaced}
                            {--sms-token= : SMS account token, use "ask" to type it hidden}
                            {--tuya-client-id= : Tuya account of the hotel}
                            {--tuya-secret= : Tuya secret, use "ask" to type it hidden}
                            {--authentica-key= : Authentica key (WhatsApp codes), use "ask" to type it hidden}
                            {--clear=* : sms, tuya or authentica: remove the account of the hotel, it then uses the one of the installation}';

    protected $description = 'Show or set the outside service accounts (SMS, door locks, WhatsApp codes) of a hotel';

    // option => [column, is a secret]
    private $options = [
      'sms-url' => ['sms_url', false],
      'sms-sender' => ['sms_sender', false],
      'sms-template' => ['sms_template', false],
      'sms-token' => ['sms_token', true],
      'tuya-client-id' => ['tuya_client_id', false],
      'tuya-secret' => ['tuya_client_secret', true],
      'authentica-key' => ['authentica_key', true],
    ];

    private $services = [
      'sms' => ['sms_url','sms_sender','sms_template','sms_token'],
      'tuya' => ['tuya_client_id','tuya_client_secret'],
      'authentica' => ['authentica_key'],
    ];

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        $integration = HotelIntegration::firstOrNew(['hotel_id' => $hotel->id]);

        foreach ($this->option('clear') as $service) {
          if (!isset($this->services[$service])) {
            $this->error('Unknown service "'.$service.'", use sms, tuya or authentica.');
            return 1;
          }
          foreach ($this->services[$service] as $column) {
            $integration->{$column} = null;
          }
        }

        foreach (['sms' => 'sms_enabled', 'otp' => 'otp_enabled'] as $option => $column) {
          $switch = $this->option($option);
          if ($switch === null || $switch === '') {
            continue;
          }
          if (!in_array($switch, ['on', 'off'])) {
            $this->error('--'.$option.' must be on or off.');
            return 1;
          }
          $integration->{$column} = $switch === 'on';
        }

        foreach ($this->options as $option => [$column, $secret]) {
          $value = $this->option($option);
          if ($value === null || $value === '') {
            continue;
          }
          if ($secret && $value === 'ask') {
            $value = $this->secret('Value for --'.$option);
          }
          $integration->{$column} = $value;
        }

        if ($integration->isDirty() || !$integration->exists) {
          $integration->hotel_id = $hotel->id;
          $integration->save();
          $this->info('Saved.');
        }

        $this->showStatus($hotel, $integration);
        return 0;
    }

    private function showStatus(Hotel $hotel, HotelIntegration $integration)
    {
        $rows = [
          ['sms', $integration->sms_enabled === false ? 'off' : 'on', 'this hotel'],
          ['otp (WhatsApp code)', $integration->otp_enabled === false ? 'off' : 'on', 'this hotel'],
        ];
        foreach ($this->options as $option => [$column, $secret]) {
          $value = $integration->{$column};
          $own = $value !== null && $value !== '';
          $rows[] = [
            $option,
            $own ? ($secret ? 'set (hidden)' : $value) : '-',
            $own ? 'this hotel' : 'installation (.env)',
          ];
        }
        $this->line('Hotel '.$hotel->id.': '.$hotel->name);
        $this->table(['setting', 'value', 'comes from'], $rows);
    }
}
