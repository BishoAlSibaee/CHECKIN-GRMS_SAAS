<?php

namespace App\Console\Commands;

use App\Models\Operator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminCreate extends Command
{
    protected $signature = 'admin:create {email : the email of the operator (the login)}
                            {name : the name}
                            {--password= : the password (a long one is made and shown once when it is left out)}
                            {--reset : an operator that exists gets a new password and loses its sessions}
                            {--no-second-step : turn the second step (the authenticator app) off, for an operator who lost the phone and the recovery codes}';

    protected $description = 'Add an operator of the administration dashboard, or reset its password or its second step';

    public function handle()
    {
        $email = strtolower(trim($this->argument('email')));
        $operator = Operator::where('email', $email)->first();

        if ($operator !== null && $this->option('no-second-step')) {
          $operator->forceFill(['totp_enabled' => false, 'totp_secret' => null, 'recovery_codes' => null, 'totp_last_step' => 0])->save();
          $operator->sessions()->delete();
          $this->info('The second step of '.$email.' is off, its sessions ended.');
          return 0;
        }
        if ($operator !== null && !$this->option('reset')) {
          $this->error('This operator exists. Use --reset for a new password.');
          return 1;
        }
        $password = $this->option('password') ?: Str::random(20);
        if (strlen($password) < 12) {
          $this->error('The password needs 12 characters at least.');
          return 1;
        }
        if ($operator === null) {
          $operator = Operator::create(['name' => $this->argument('name'), 'email' => $email, 'password' => Hash::make($password)]);
          $this->info('Operator '.$email.' created.');
        } else {
          $operator->forceFill(['password' => Hash::make($password), 'active' => true])->save();
          $operator->sessions()->delete();
          $this->info('New password for '.$email.'; its sessions ended.');
        }
        if (!$this->option('password')) {
          $this->line('Password (shown only now): '.$password);
        }
        return 0;
    }
}
