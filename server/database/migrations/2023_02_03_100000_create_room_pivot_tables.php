<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateRoomPivotTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('booking_rooms', function (Blueprint $table) {
          $table->integer('booking_id',false,true);
          $table->integer('room_id',false,true);
          $table->primary(['booking_id','room_id']);
          $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('cascade');
          $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');
        });
        Schema::create('suite_rooms', function (Blueprint $table) {
          $table->integer('suite_id',false,true);
          $table->integer('room_id',false,true);
          $table->primary(['suite_id','room_id']);
          $table->foreign('suite_id')->references('id')->on('suites')->onDelete('cascade');
          $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');
        });
        Schema::create('serverdevice_rooms', function (Blueprint $table) {
          $table->integer('serverdevice_id');
          $table->integer('room_id',false,true);
          $table->primary(['serverdevice_id','room_id']);
          $table->foreign('serverdevice_id')->references('id')->on('serverdevices')->onDelete('cascade');
          $table->foreign('room_id')->references('id')->on('rooms')->onDelete('cascade');
        });

        // fill the pivots from the existing '-' separated lists
        $this->backfill('bookings','AddRoomId','booking_rooms','booking_id');
        $this->backfill('suites','RoomsId','suite_rooms','suite_id');
        $this->backfill('serverdevices','roomsIds','serverdevice_rooms','serverdevice_id');
    }

    private function backfill($table,$column,$pivot,$key)
    {
        $validRooms = DB::table('rooms')->pluck('id')->flip();
        foreach (DB::table($table)->select('id',$column)->get() as $row) {
          $ids = array_unique(array_filter(array_map('trim',explode('-',(string)$row->$column)),'ctype_digit'));
          foreach ($ids as $roomId) {
            if ((int)$roomId > 0 && isset($validRooms[(int)$roomId])) {
              DB::table($pivot)->insertOrIgnore([$key => $row->id,'room_id' => (int)$roomId]);
            }
          }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('serverdevice_rooms');
        Schema::dropIfExists('suite_rooms');
        Schema::dropIfExists('booking_rooms');
    }
}
