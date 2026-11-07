<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PairingOfControlDevices extends Migration
{
    /**
     * A control device pairs once with the enrollment secret of its hotel, like a room tablet.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('serverdevices', function (Blueprint $table) {
          $table->timestamp('paired_at')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('serverdevices', function (Blueprint $table) {
          $table->dropColumn('paired_at');
        });
    }
}
