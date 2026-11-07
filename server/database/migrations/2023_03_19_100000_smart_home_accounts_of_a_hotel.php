<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SmartHomeAccountsOfAHotel extends Migration
{
    /**
     * The accounts the Android apps log in to the smart home clouds with (the Tuya app account where the devices of the hotel are, and the lock
     * account). They used to come from a list of all the hotels that any app could ask for: now they are kept encrypted for each hotel, set by
     * the operator, and given only to an app that is logged in (a paired control device, an installer).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hotel_integrations', function (Blueprint $table) {
          $table->text('smart_user')->nullable();
          $table->text('smart_password')->nullable();
          $table->text('lock_user')->nullable();
          $table->text('lock_password')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('hotel_integrations', function (Blueprint $table) {
          $table->dropColumn(['smart_user','smart_password','lock_user','lock_password']);
        });
    }
}
