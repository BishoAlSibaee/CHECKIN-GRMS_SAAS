<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StaffTokensWithSanctum extends Migration
{
    /**
     * Login tokens are now the Sanctum ones (stored hashed, one per device). They get an
     * end date and the hotel they belong to, and the home-made clear text token of an
     * employee goes away.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('personal_access_tokens', function (Blueprint $table) {
          $table->timestamp('expires_at')->nullable()->index();
          $table->integer('hotel_id',false,true)->nullable();
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
        });

        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->dropColumn('mytoken');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->string('mytoken')->default('');
        });

        Schema::table('personal_access_tokens', function (Blueprint $table) {
          $table->dropForeign(['hotel_id']);
          $table->dropColumn(['hotel_id','expires_at']);
        });
    }
}
