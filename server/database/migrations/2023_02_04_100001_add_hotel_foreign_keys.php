<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddHotelForeignKeys extends Migration
{
    /**
     * table => column holding the hotel id
     */
    private $columns = [
      'clients' => 'Hotel',
      'bookings' => 'Hotel',
      'rooms' => 'hotel',
      'suites' => 'Hotel',
      'roomtypes' => 'hotelId',
      'projectsvariables' => 'Hotel',
      'facilitys' => 'Hotel',
      'restaurantmenues' => 'Hotel',
      'restaurantitems' => 'Hotel',
      'restaurantorders' => 'Hotel',
      'serviceorders' => 'Hotel',
      'laundryitems' => 'Hotel',
      'coffeeshopmenues' => 'Hotel',
      'coffeeshopitems' => 'Hotel',
    ];

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // rooms.hotel used to default to 0, which is not a hotel
        DB::statement('ALTER TABLE `rooms` MODIFY `hotel` INT UNSIGNED NOT NULL DEFAULT 1');
        DB::table('rooms')->where('hotel',0)->update(['hotel' => 1]);

        // make sure every hotel id already used by existing rows has a hotel
        foreach ($this->columns as $table => $column) {
          foreach (DB::table($table)->distinct()->pluck($column) as $id) {
            if ($id > 0 && !DB::table('hotels')->where('id',$id)->exists()) {
              DB::table('hotels')->insert(['id' => $id,'name' => 'Hotel '.$id,'created_at' => now(),'updated_at' => now()]);
            }
          }
        }

        foreach ($this->columns as $table => $column) {
          Schema::table($table, function (Blueprint $t) use ($column) {
            $t->foreign($column)->references('id')->on('hotels');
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
        foreach ($this->columns as $table => $column) {
          Schema::table($table, function (Blueprint $t) use ($column) {
            $t->dropForeign([$column]);
          });
        }
    }
}
