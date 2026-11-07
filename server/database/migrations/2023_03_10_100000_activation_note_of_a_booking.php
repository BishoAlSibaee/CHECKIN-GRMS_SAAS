<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ActivationNoteOfABooking extends Migration
{
    /**
     * What happened when an upcoming reservation was activated (a room was replaced) or why it could not be (no free room).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
          $table->string('ActivationNote')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
          $table->dropColumn('ActivationNote');
        });
    }
}
