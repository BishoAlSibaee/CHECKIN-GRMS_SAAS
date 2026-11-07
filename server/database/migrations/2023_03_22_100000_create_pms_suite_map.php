<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The id of a suite at the PMS <-> the suite of GRMS (docs/pms-contract.md, section 5: a reservation that carries `suite` is a whole-suite booking).
 */
class CreatePmsSuiteMap extends Migration
{
    public function up()
    {
        Schema::create('pms_suite_map', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          // the id of the suite at the PMS, as the PMS writes it
          $table->string('code',40);
          $table->integer('suite_id',false,true);
          $table->timestamps();
          $table->unique(['hotel_id','code']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('pms_suite_map');
    }
}
