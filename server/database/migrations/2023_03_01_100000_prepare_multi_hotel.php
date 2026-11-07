<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrepareMultiHotel extends Migration
{
    /**
     * Tables that did not have a hotel column and now get hotel_id.
     */
    private $newHotelColumn = [
      'buildings','floors','serviceemployees','serverdevices','doorsopens','otherinvoices',
      'restaurantorderitems','facilityusers','parkings','elevators',
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // ---- what identifies a hotel and where it lives
        Schema::table('hotels', function (Blueprint $table) {
          $table->string('slug',60)->nullable();
          $table->string('domain',190)->nullable();
          $table->string('base_url')->nullable();
          $table->string('firebase_prefix',60)->nullable();
          $table->string('country',2)->default('SA');
          $table->string('timezone',40)->default('Asia/Riyadh');
          $table->boolean('active')->default(true);
        });
        foreach (DB::table('hotels')->get() as $hotel) {
          DB::table('hotels')->where('id',$hotel->id)->update([
            'slug' => 'hotel-'.$hotel->id,
            'firebase_prefix' => $hotel->id == 1 ? 'apiTest' : 'hotel'.$hotel->id,
          ]);
        }
        Schema::table('hotels', function (Blueprint $table) {
          $table->unique('slug');
          $table->unique('domain');
          $table->unique('firebase_prefix');
        });

        // ---- hotel_id on every table that belongs to a hotel
        $defaultHotel = DB::table('hotels')->min('id');
        foreach ($this->newHotelColumn as $name) {
          Schema::table($name, function (Blueprint $table) {
            $table->integer('hotel_id',false,true)->nullable();
          });
          if ($defaultHotel !== null) {
            DB::table($name)->update(['hotel_id' => $defaultHotel]);
          }
          DB::statement("ALTER TABLE `$name` MODIFY `hotel_id` INT UNSIGNED NOT NULL");
          Schema::table($name, function (Blueprint $table) {
            $table->foreign('hotel_id')->references('id')->on('hotels');
          });
        }

        // ---- numbers are unique inside a hotel, not in the whole system
        Schema::table('rooms', function (Blueprint $table) {
          $table->dropUnique('rooms_roomnumber_unique');
          $table->unique(['hotel','RoomNumber']);
        });
        DB::statement('ALTER TABLE `rooms` ALTER `hotel` DROP DEFAULT');
        Schema::table('suites', function (Blueprint $table) {
          $table->dropUnique('suites_suitenumber_unique');
          $table->unique(['Hotel','SuiteNumber']);
        });
        Schema::table('buildings', function (Blueprint $table) {
          $table->dropUnique('buildings_buildingno_unique');
          $table->dropUnique('buildings_buildingname_unique');
          $table->unique(['hotel_id','buildingNo']);
          $table->unique(['hotel_id','buildingName']);
        });
        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->dropUnique('serviceemployees_jobnumber_unique');
          $table->unique(['hotel_id','jobNumber']);
        });
        Schema::table('projectsvariables', function (Blueprint $table) {
          $table->unique('Hotel');
        });

        // ---- indexes start with the hotel
        Schema::table('bookings', function (Blueprint $table) {
          $table->dropIndex('bookings_roomnumber_status_index');
          $table->dropIndex('bookings_startdate_enddate_index');
          $table->index(['Hotel','RoomNumber','Status']);
          $table->index(['Hotel','StartDate','EndDate']);
        });
    }

    /**
     * A plain index on the hotel column, kept because the foreign key needs one.
     */
    private function plainIndex($table,$column,$name)
    {
        $exists = DB::selectOne('select 1 as x from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ?',[$table,$name]);
        if (!$exists) {
          Schema::table($table, function (Blueprint $t) use ($column,$name) {
            $t->index($column,$name);
          });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // the foreign keys now use the composite indexes, give them a plain index before those are dropped
        $this->plainIndex('bookings','Hotel','bookings_hotel_index');
        $this->plainIndex('projectsvariables','Hotel','projectsvariables_hotel_index');
        $this->plainIndex('serviceemployees','hotel_id','serviceemployees_hotel_index');
        $this->plainIndex('buildings','hotel_id','buildings_hotel_index');
        $this->plainIndex('suites','Hotel','suites_hotel_index');
        $this->plainIndex('rooms','hotel','rooms_hotel_index');

        Schema::table('bookings', function (Blueprint $table) {
          $table->dropIndex(['Hotel','RoomNumber','Status']);
          $table->dropIndex(['Hotel','StartDate','EndDate']);
          $table->index(['RoomNumber','Status']);
          $table->index(['StartDate','EndDate']);
        });
        Schema::table('projectsvariables', function (Blueprint $table) {
          $table->dropUnique(['Hotel']);
        });
        Schema::table('serviceemployees', function (Blueprint $table) {
          $table->dropUnique(['hotel_id','jobNumber']);
          $table->unique('jobNumber');
        });
        Schema::table('buildings', function (Blueprint $table) {
          $table->dropUnique(['hotel_id','buildingNo']);
          $table->dropUnique(['hotel_id','buildingName']);
          $table->unique('buildingNo');
          $table->unique('buildingName');
        });
        Schema::table('suites', function (Blueprint $table) {
          $table->dropUnique(['Hotel','SuiteNumber']);
          $table->unique('SuiteNumber');
        });
        DB::statement('ALTER TABLE `rooms` ALTER `hotel` SET DEFAULT 1');
        Schema::table('rooms', function (Blueprint $table) {
          $table->dropUnique(['hotel','RoomNumber']);
          $table->unique('RoomNumber');
        });
        foreach (array_reverse($this->newHotelColumn) as $name) {
          Schema::table($name, function (Blueprint $table) {
            $table->dropForeign(['hotel_id']);
            $table->dropColumn('hotel_id');
          });
        }
        Schema::table('hotels', function (Blueprint $table) {
          $table->dropUnique(['slug']);
          $table->dropUnique(['domain']);
          $table->dropUnique(['firebase_prefix']);
          $table->dropColumn(['slug','domain','base_url','firebase_prefix','country','timezone','active']);
        });
    }
}
