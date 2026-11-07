<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInstallerTables extends Migration
{
    /**
     * The installers of the platform: the people who program the smart devices of the hotels. Like the operators they are not staff of a hotel (no hotel_id); an
     * operator says which hotels each of them may enter. Their second step (a code of an authenticator app) is not optional. Everything they do is written in
     * installer_audit. A hotel employee of the department Installer is a normal employee of his hotel (serviceemployees); the installers of the platform
     * get a shadow employee in each hotel they enter (serviceemployees.installer_id), so the routes of the hotel work for them with no change.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('installers', function (Blueprint $table) {
          $table->increments('id');
          $table->string('name',100);
          $table->string('username',120)->unique();
          $table->string('password');
          $table->boolean('active')->default(true);
          $table->text('totp_secret')->nullable();
          $table->boolean('totp_enabled')->default(false);
          $table->text('recovery_codes')->nullable();
          $table->unsignedBigInteger('totp_last_step')->default(0);
          $table->unsignedInteger('created_by')->nullable();
          $table->timestamp('last_login_at')->nullable();
          $table->timestamps();
        });

        Schema::create('installer_hotels', function (Blueprint $table) {
          $table->increments('id');
          $table->unsignedInteger('installer_id');
          $table->foreign('installer_id')->references('id')->on('installers')->onDelete('cascade');
          $table->unsignedInteger('hotel_id');
          $table->unsignedInteger('granted_by')->nullable();
          $table->timestamp('granted_at')->nullable();
          // the row stays when the access is taken away: who had it and when is history
          $table->timestamp('revoked_at')->nullable();
          $table->unique(['installer_id','hotel_id']);
        });

        Schema::create('installer_sessions', function (Blueprint $table) {
          $table->increments('id');
          $table->unsignedInteger('installer_id');
          $table->foreign('installer_id')->references('id')->on('installers')->onDelete('cascade');
          $table->string('token_hash',64)->unique();
          $table->string('ip',45)->nullable();
          $table->string('device',120)->nullable();
          $table->timestamp('expires_at');
          $table->timestamp('last_used_at')->nullable();
          $table->timestamps();
        });

        Schema::create('installer_audit', function (Blueprint $table) {
          $table->bigIncrements('id');
          // installer: an installer of the platform; hotel_user: an employee of the hotel of the department Installer
          $table->string('actor_type',12);
          $table->unsignedInteger('installer_id')->nullable();
          $table->unsignedInteger('employee_id')->nullable();
          $table->string('actor_name',120);
          $table->unsignedInteger('hotel_id')->nullable();
          $table->string('action',80);
          $table->string('target',160)->nullable();
          $table->text('detail')->nullable();
          // server: written by the server for a request it served; app: told by the app about what it did itself (the smart home SDK, the database)
          $table->string('source',8);
          $table->string('ip',45)->nullable();
          $table->timestamp('created_at')->useCurrent();
          $table->index(['hotel_id','created_at']);
          $table->index(['installer_id','created_at']);
          $table->index('action');
        });

        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->unsignedInteger('installer_id')->nullable()->index();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->dropColumn('installer_id');
        });
        Schema::dropIfExists('installer_audit');
        Schema::dropIfExists('installer_sessions');
        Schema::dropIfExists('installer_hotels');
        Schema::dropIfExists('installers');
    }
}
