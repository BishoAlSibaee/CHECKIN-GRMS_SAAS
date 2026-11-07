<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProjectvariablesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('projectsvariables', function (Blueprint $table) {
          $table->increments('id');
          $table->string('projectName',25);
          $table->text('projectPassword');
          $table->integer('Hotel',false,true);
          $table->text('ServiceSwitchButtons');
          $table->integer('Temp',false,true);
          $table->integer('Interval',false,true);
          $table->integer('DoorWarning',false,true);
          $table->boolean('CheckinModeActive')->default(0);
          $table->integer('CheckInModeTime',false,true);
          $table->text('CheckinActions');
          $table->boolean('CheckoutModeActive')->default(0);
          $table->integer('CheckOutModeTime',false,true);
          $table->text('CheckoutActions');
          $table->string('WelcomeMessage');
          $table->string('Logo');
          $table->boolean('PoweroffClientIn')->default(0);
          $table->boolean('PoweroffAfterHK')->default(0);
          $table->boolean('ACSenarioActive')->default(0);
          $table->text('OnClientBack');
          $table->integer('HKCleanupTime')->default(30);
          $table->string('TuyaClientId',100);
          $table->string('TuyaClientSecret',100);
          $table->boolean('GuestApp');
          $table->boolean('PowerSaver');
          $table->time('CheckoutTime')->default('14:00:00');
          $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('projectsvariables');
    }
}
