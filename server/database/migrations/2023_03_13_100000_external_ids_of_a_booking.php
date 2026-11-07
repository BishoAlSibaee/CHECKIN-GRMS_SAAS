<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ExternalIdsOfABooking extends Migration
{
    /**
     * A reservation that comes from a PMS keeps the id of the reservation and of the guest at the PMS (docs/pms-contract.md, section 3).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
          $table->string('source',10)->default('grms');
          $table->string('external_id',64)->nullable();
          $table->string('external_guest_id',64)->nullable();
          $table->string('confirmation_code',40)->nullable();
          $table->index(['source','external_id']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
          $table->dropIndex(['source','external_id']);
          $table->dropColumn(['source','external_id','external_guest_id','confirmation_code']);
        });
    }
}
