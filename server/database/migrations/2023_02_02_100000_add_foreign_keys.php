<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddForeignKeys extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('suites', function (Blueprint $table) {
          $table->foreign('BuildingId')->references('id')->on('buildings');
          $table->foreign('FloorId')->references('id')->on('floors');
        });
        Schema::table('facilitys', function (Blueprint $table) {
          $table->foreign('TypeId')->references('id')->on('facilitytypes');
        });
        Schema::table('restaurantmenues', function (Blueprint $table) {
          $table->foreign('FacilityId')->references('id')->on('facilitys');
        });
        Schema::table('laundryitems', function (Blueprint $table) {
          $table->foreign('Facility')->references('id')->on('facilitys');
        });
        Schema::table('parkings', function (Blueprint $table) {
          $table->foreign('building_id')->references('id')->on('buildings');
        });
        Schema::table('elevators', function (Blueprint $table) {
          $table->foreign('building_id')->references('id')->on('buildings');
        });
        Schema::table('elevator_permissions', function (Blueprint $table) {
          $table->foreign('elevator_id')->references('id')->on('elevators')->onDelete('cascade');
          $table->foreign('permission_id')->references('id')->on('elevator_floors')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('elevator_permissions', function (Blueprint $table) {
          $table->dropForeign(['elevator_id']);
          $table->dropForeign(['permission_id']);
        });
        Schema::table('elevators', function (Blueprint $table) {
          $table->dropForeign(['building_id']);
        });
        Schema::table('parkings', function (Blueprint $table) {
          $table->dropForeign(['building_id']);
        });
        Schema::table('laundryitems', function (Blueprint $table) {
          $table->dropForeign(['Facility']);
        });
        Schema::table('restaurantmenues', function (Blueprint $table) {
          $table->dropForeign(['FacilityId']);
        });
        Schema::table('facilitys', function (Blueprint $table) {
          $table->dropForeign(['TypeId']);
        });
        Schema::table('suites', function (Blueprint $table) {
          $table->dropForeign(['BuildingId']);
          $table->dropForeign(['FloorId']);
        });
    }
}
