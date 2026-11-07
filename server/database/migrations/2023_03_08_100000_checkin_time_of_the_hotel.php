<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CheckinTimeOfTheHotel extends Migration
{
    /**
     * The time of the day a reservation of a guest who arrives later becomes active (next to CheckoutTime): an hour after the checkout time.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('projectsvariables', function (Blueprint $table) {
          $table->time('CheckinTime')->default('15:00:00');
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('projectsvariables', function (Blueprint $table) {
          $table->dropColumn('CheckinTime');
        });
    }
}
