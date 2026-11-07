<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class PairingOfRoomDevices extends Migration
{
    /**
     * A room tablet (and later a control device) pairs once with the enrollment secret of its hotel and then
     * renews its own tokens. The hotel keeps only a hash of the secret, a room remembers that it is paired,
     * and a refresh token that was used is marked (it works a few minutes more, then it is a stolen one).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hotels', function (Blueprint $table) {
          $table->string('enrollment_hash', 64)->nullable();
        });
        Schema::table('rooms', function (Blueprint $table) {
          $table->timestamp('paired_at')->nullable();
        });
        Schema::table('personal_access_tokens', function (Blueprint $table) {
          $table->timestamp('rotated_at')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
          $table->dropColumn('rotated_at');
        });
        Schema::table('rooms', function (Blueprint $table) {
          $table->dropColumn('paired_at');
        });
        Schema::table('hotels', function (Blueprint $table) {
          $table->dropColumn('enrollment_hash');
        });
    }
}
