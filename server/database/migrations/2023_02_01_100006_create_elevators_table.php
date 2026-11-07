<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateElevatorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('elevators', function (Blueprint $table) {
          $table->charset = 'utf8';
          $table->collation = 'utf8_unicode_ci';
          $table->integer('id', true);
          $table->integer('building_id',false,true);
          $table->integer('number');
          $table->string('buildingName',40);
          $table->integer('buildingNumber');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('elevators');
    }
}
