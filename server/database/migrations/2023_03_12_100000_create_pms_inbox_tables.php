<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePmsInboxTables extends Migration
{
    /**
     * What GRMS needs to receive the events of a PMS (docs/pms-contract.md): the setting of the link of each hotel (the protocol and the mode of
     * each flow), the events that arrived, the last version seen of every entity, and the codes of the rooms of the PMS.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pms_settings', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->unique('hotel_id');
          // the id of the hotel at the PMS (hotel.pms_id of every message)
          $table->string('pms_hotel_id',40)->nullable();
          // legacy: the old routes of the first link; v1: this contract. Only one is active for a hotel
          $table->string('protocol',8)->default('legacy');
          // off | shadow | live, for each flow
          $table->string('reservations',8)->default('off');
          $table->string('stays',8)->default('off');
          $table->string('housekeeping',8)->default('off');
          $table->string('charges',8)->default('off');
          $table->timestamps();
        });

        Schema::create('pms_events', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->string('event_id',64);
          $table->string('type',40);
          $table->string('entity_type',20)->nullable();
          $table->string('entity_id',64)->nullable();
          $table->unsignedBigInteger('version')->default(0);
          // accepted | shadow | stale | rejected
          $table->string('status',10);
          $table->string('reason',80)->nullable();
          $table->longText('payload');
          $table->timestamp('occurred_at')->nullable();
          $table->timestamp('received_at')->nullable();
          $table->timestamps();
          $table->unique(['hotel_id','event_id']);
          $table->index(['hotel_id','status']);
          $table->index(['hotel_id','entity_type','entity_id']);
        });

        Schema::create('pms_entity_versions', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->string('entity_type',20);
          $table->string('entity_id',64);
          $table->unsignedBigInteger('version');
          $table->timestamps();
          $table->unique(['hotel_id','entity_type','entity_id']);
        });

        Schema::create('pms_room_map', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          // the code of the room at the PMS, as the PMS writes it (never changed)
          $table->string('code',40);
          $table->integer('room_id',false,true);
          $table->timestamps();
          $table->unique(['hotel_id','code']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pms_room_map');
        Schema::dropIfExists('pms_entity_versions');
        Schema::dropIfExists('pms_events');
        Schema::dropIfExists('pms_settings');
    }
}
