<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdminMetricsTables extends Migration
{
    /**
     * What the administration dashboard shows (decided with the owner: the numbers are kept in a table of their own, one row for each hotel and day,
     * so the history stays and the dashboard does not count the big tables of the hotels every time), and the log of what the operators did.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hotel_metrics_daily', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->date('day');
          // the state of the hotel when the numbers were taken last that day
          $table->unsignedInteger('rooms_total')->default(0);
          $table->unsignedInteger('rooms_occupied')->default(0);
          $table->unsignedInteger('rooms_out_of_service')->default(0);
          $table->unsignedInteger('tablets_online')->default(0);
          $table->unsignedInteger('stays_active')->default(0);
          // what happened that day
          $table->unsignedInteger('reservations_created')->default(0);
          $table->unsignedInteger('service_orders')->default(0);
          $table->unsignedInteger('restaurant_orders')->default(0);
          $table->unsignedInteger('pms_events_accepted')->default(0);
          $table->unsignedInteger('pms_events_rejected')->default(0);
          $table->unsignedInteger('pms_out_sent')->default(0);
          $table->unsignedInteger('pms_charges_posted')->default(0);
          // what waits now
          $table->unsignedInteger('pms_out_waiting')->default(0);
          $table->unsignedInteger('pms_review_open')->default(0);
          $table->timestamp('collected_at')->nullable();
          $table->timestamps();
          $table->unique(['hotel_id','day']);
        });

        Schema::create('admin_audit', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('operator_id',false,true)->nullable();
          $table->integer('hotel_id',false,true)->nullable();
          $table->string('action',60);
          $table->text('detail')->nullable();
          $table->string('ip',45)->nullable();
          $table->timestamps();
          $table->index(['hotel_id','created_at']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('admin_audit');
        Schema::dropIfExists('hotel_metrics_daily');
    }
}
