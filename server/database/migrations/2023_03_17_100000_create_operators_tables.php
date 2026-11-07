<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOperatorsTables extends Migration
{
    /**
     * The operators of GRMS: the people who run the platform and see all the hotels (the administration dashboard). They are not staff of a hotel:
     * no hotel_id, their own login (email + password, and optionally a code from an authenticator app) and their own sessions.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('operators', function (Blueprint $table) {
          $table->increments('id');
          $table->string('name',100);
          $table->string('email',190)->unique();
          $table->string('password');
          $table->boolean('active')->default(true);
          // the second step (optional): a secret for an authenticator app, the codes for a lost phone, the last 30 seconds step that was used
          $table->text('totp_secret')->nullable();
          $table->boolean('totp_enabled')->default(false);
          $table->text('recovery_codes')->nullable();
          $table->unsignedBigInteger('totp_last_step')->default(0);
          $table->timestamp('last_login_at')->nullable();
          $table->timestamps();
        });

        Schema::create('operator_sessions', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('operator_id',false,true);
          $table->foreign('operator_id')->references('id')->on('operators')->onDelete('cascade');
          // only a hash of the token is kept
          $table->string('token_hash',64)->unique();
          $table->string('ip',45)->nullable();
          $table->string('device',120)->nullable();
          $table->timestamp('expires_at');
          $table->timestamp('last_used_at')->nullable();
          $table->timestamps();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('operator_sessions');
        Schema::dropIfExists('operators');
    }
}
