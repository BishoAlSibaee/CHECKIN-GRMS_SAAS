<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePmsReviewTables extends Migration
{
    /**
     * The nightly comparison of the two systems (docs/pms-contract.md, section 7) and the revenue codes the PMS offers (first synchronisation, section 8b).
     *
     * @return void
     */
    public function up()
    {
        // a difference found by the comparison: shown for review, nothing is corrected by itself
        Schema::create('pms_differences', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->date('day');
          // reservation_missing_in_grms | reservation_missing_in_pms | dates_differ | rooms_differ | charge_missing_in_pms | charge_missing_in_grms | amount_differs
          $table->string('kind',40);
          $table->string('reference',64);
          $table->text('detail')->nullable();
          $table->boolean('resolved')->default(false);
          $table->timestamps();
          $table->index(['hotel_id','resolved']);
          $table->unique(['hotel_id','day','kind','reference']);
        });

        // the revenue / transaction codes of the PMS, for the accountant who links the items of the menus
        Schema::create('pms_revenue_codes', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->string('code',60);
          $table->string('name')->nullable();
          $table->timestamps();
          $table->unique(['hotel_id','code']);
        });

        // when the last comparison was made (one a day, at 03:00 of the hotel)
        Schema::table('pms_settings', function (Blueprint $table) {
          $table->date('last_reconciled_on')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::table('pms_settings', function (Blueprint $table) {
          $table->dropColumn('last_reconciled_on');
        });
        Schema::dropIfExists('pms_revenue_codes');
        Schema::dropIfExists('pms_differences');
    }
}
