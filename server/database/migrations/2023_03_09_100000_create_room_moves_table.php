<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoomMovesTable extends Migration
{
    /**
     * The log of the guests who were moved from a room to another during the stay.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('room_moves', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->integer('booking_id',false,true);
          $table->integer('from_room_id',false,true);
          $table->integer('to_room_id',false,true);
          $table->integer('from_room_number',false,true);
          $table->integer('to_room_number',false,true);
          // who made the move: an employee id, or 0 for the system / the PMS
          $table->integer('moved_by',false,true)->default(0);
          $table->string('source',20)->default('reception');
          $table->string('reason')->nullable();
          $table->timestamps();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('room_moves');
    }
}
