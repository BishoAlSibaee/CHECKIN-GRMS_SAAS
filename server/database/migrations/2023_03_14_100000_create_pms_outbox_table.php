<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePmsOutboxTable extends Migration
{
    /**
     * What GRMS sends to a PMS (docs/pms-contract.md, sections 4 and 6): every event is kept until the PMS accepted it (the outbox), and
     * repeated with growing delays; where to send and in which currency are settings of the link of the hotel.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pms_settings', function (Blueprint $table) {
          // https://<pms>/api/grms/v1
          $table->string('pms_base_url')->nullable();
          $table->string('currency',3)->default('SAR');
        });

        Schema::create('pms_outbox', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->string('event_id',64)->unique();
          $table->string('type',40);
          $table->string('entity_type',20);
          $table->string('entity_id',64);
          $table->unsignedBigInteger('version');
          // the whole envelope, as it is sent
          $table->longText('payload');
          // pending: waits to be sent | sent: the PMS has it | rejected: the PMS refused it | review: gave up after the last delay |
          // shadow: kept, never sent | superseded: a newer event of the same entity replaced it
          $table->string('status',10);
          $table->unsignedTinyInteger('attempts')->default(0);
          $table->timestamp('next_attempt_at')->nullable();
          $table->string('reason',120)->nullable();
          $table->timestamp('sent_at')->nullable();
          $table->timestamps();
          $table->index(['hotel_id','status','next_attempt_at']);
          $table->index(['hotel_id','entity_type','entity_id']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pms_outbox');
        Schema::table('pms_settings', function (Blueprint $table) {
          $table->dropColumn(['pms_base_url','currency']);
        });
    }
}
