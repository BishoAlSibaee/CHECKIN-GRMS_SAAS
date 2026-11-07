<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropUnusedDeviceTables extends Migration
{
    /**
     * The device catalog tables were not used by any code of this project and belong
     * to no hotel. elevator_floors stays: it is the list of floor names every building uses.
     *
     * @return void
     */
    public function up()
    {
        Schema::dropIfExists('dpenumes');
        Schema::dropIfExists('dpvalues');
        Schema::dropIfExists('devicedps');
        Schema::dropIfExists('devices');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::create('devices', function (Blueprint $table) {
          $table->charset = 'utf8';
          $table->collation = 'utf8_unicode_ci';
          $table->string('id',50)->primary();
          $table->string('name',40);
          $table->integer('room');
          $table->string('type',40);
        });
        Schema::create('devicedps', function (Blueprint $table) {
          $table->charset = 'utf8';
          $table->collation = 'utf8_unicode_ci';
          $table->integer('id', true);
          $table->string('device_id',50);
          $table->boolean('type');
        });
        Schema::create('dpenumes', function (Blueprint $table) {
          $table->charset = 'utf8';
          $table->collation = 'utf8_unicode_ci';
          $table->integer('id', true);
          $table->integer('devicedp_id');
          $table->string('enume',30);
        });
        Schema::create('dpvalues', function (Blueprint $table) {
          $table->charset = 'utf8';
          $table->collation = 'utf8_unicode_ci';
          $table->integer('id', true);
          $table->integer('devicedp_id');
          $table->double('max');
          $table->double('min');
          $table->double('step');
          $table->string('unit',30);
        });
    }
}
