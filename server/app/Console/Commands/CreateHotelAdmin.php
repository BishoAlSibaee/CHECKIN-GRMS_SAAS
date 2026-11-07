<?php

namespace App\Console\Commands;

use App\Models\Hotel;
use App\Models\Serviceemployee;
use App\Support\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateHotelAdmin extends Command
{
    protected $signature = 'hotel:admin {hotel : id or slug of the hotel}
                            {--name= : name of the administrator}
                            {--job-number= : job number, 3 to 10 digits, it is used to log in}
                            {--mobile= : mobile number}
                            {--password= : password (leave out to be asked, it is not shown)}';

    protected $description = 'Create an administrator of a hotel (the apps can only add employees once one can log in)';

    public function handle()
    {
        $hotel = Hotel::where('id', $this->argument('hotel'))->orWhere('slug', $this->argument('hotel'))->first();
        if ($hotel == null) {
          $this->error('No such hotel.');
          return 1;
        }

        $data = [
          'name' => $this->option('name') ?: $this->ask('Name'),
          'job_number' => $this->option('job-number') ?: $this->ask('Job number (3 to 10 digits)'),
          'mobile' => $this->option('mobile') ?: $this->ask('Mobile number'),
          'password' => $this->option('password') ?: $this->secret('Password (at least 8 characters)'),
        ];

        $taken = Serviceemployee::forHotel($hotel->id)->where('jobNumber', $data['job_number'])->exists();
        $validator = Validator::make($data, [
          'name' => 'required|max:100',
          'job_number' => 'required|numeric|digits_between:3,10',
          'mobile' => 'required|max:20',
          'password' => 'required|min:8',
        ]);
        if ($taken) {
          $this->error('This job number is already used in the hotel.');
          return 1;
        }
        if ($validator->fails()) {
          foreach ($validator->errors()->all() as $error) {
            $this->error($error);
          }
          return 1;
        }

        Tenant::runAs($hotel, function () use ($data) {
          $admin = new Serviceemployee();
          $admin->projectId = Tenant::id();
          $admin->name = $data['name'];
          $admin->jobNumber = $data['job_number'];
          $admin->password = password_hash($data['password'], PASSWORD_DEFAULT);
          $admin->department = 'Admin';
          $admin->mobile = $data['mobile'];
          $admin->token = '';
          $admin->control = 'all';
          $admin->logedin = 0;
          $admin->save();
        });

        $this->info('Administrator '.$data['name'].' created for '.$hotel->name.'. He logs in with job number '.$data['job_number'].'.');
        return 0;
    }
}
