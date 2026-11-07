<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDpvaluesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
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

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dpvalues');
    }
}
