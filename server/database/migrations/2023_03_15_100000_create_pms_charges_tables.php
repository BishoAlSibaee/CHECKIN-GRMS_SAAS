<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePmsChargesTables extends Migration
{
    /**
     * The charges of the orders of the rooms, posted to the folio of the guest at the PMS (docs/pms-contract.md, section 6).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pms_settings', function (Blueprint $table) {
          // GRMS never computes tax: it says whether the prices it sends include it
          $table->boolean('prices_include_tax')->default(true);
        });

        // the code the PMS uses for an item of a menu (revenue / transaction code): opaque, filled by the accountant of the hotel
        Schema::create('pms_item_map', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          // restaurant | coffee
          $table->string('item_type',12);
          $table->integer('item_id',false,true);
          $table->string('code',60)->nullable();
          $table->timestamps();
          $table->unique(['hotel_id','item_type','item_id']);
        });

        Schema::create('pms_charges', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          // the idempotency key the PMS sees: the same charge is posted once
          $table->string('charge_id',64)->unique();
          $table->string('source_type',20);
          $table->integer('source_id',false,true);
          $table->integer('booking_id',false,true);
          $table->string('department',20);
          // the whole body that is sent
          $table->longText('payload');
          // pending: waits to be posted | posted | rejected: the PMS refused it (reception decides) | review: gave up after the last delay |
          // shadow: kept, never sent | void_pending: posted, the order was cancelled, the void waits | voided | cancelled: never posted, the order was cancelled
          $table->string('status',12);
          $table->unsignedTinyInteger('attempts')->default(0);
          $table->timestamp('next_attempt_at')->nullable();
          $table->string('reason',120)->nullable();
          $table->string('folio_entry_id',80)->nullable();
          $table->timestamp('posted_at')->nullable();
          $table->timestamps();
          $table->unique(['hotel_id','source_type','source_id']);
          $table->index(['hotel_id','status','next_attempt_at']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pms_charges');
        Schema::dropIfExists('pms_item_map');
        Schema::table('pms_settings', function (Blueprint $table) {
          $table->dropColumn('prices_include_tax');
        });
    }
}
