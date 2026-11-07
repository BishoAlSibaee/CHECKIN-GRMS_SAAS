<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The power scenario of the control device (the power goes off when the door was closed and nobody is in the room):
 * it can be stopped for the whole hotel when something is wrong with it, and it can be limited to the rooms that are booked.
 */
class PowerScenarioSettings extends Migration
{
    public function up()
    {
        Schema::table('projectsvariables', function (Blueprint $table) {
            $table->boolean('PowerScenarioActive')->default(1);
            // 1: the booked rooms only, 0: every room of the hotel
            $table->boolean('PowerScenarioBookedOnly')->default(1);
        });
    }

    public function down()
    {
        Schema::table('projectsvariables', function (Blueprint $table) {
            $table->dropColumn(['PowerScenarioActive', 'PowerScenarioBookedOnly']);
        });
    }
}
