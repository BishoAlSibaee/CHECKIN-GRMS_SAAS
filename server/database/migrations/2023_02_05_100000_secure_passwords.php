<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SecurePasswords extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // a bcrypt hash needs 60 characters, the column was varchar(50)
        DB::statement('ALTER TABLE `facilityusers` MODIFY `Password` VARCHAR(255) NOT NULL');

        // hash the passwords that are still stored as plain text
        foreach (DB::table('facilityusers')->select('id','Password')->get() as $user) {
          if (strpos($user->Password,'$2y$') !== 0) {
            DB::table('facilityusers')->where('id',$user->id)->update(['Password' => Hash::make($user->Password)]);
          }
        }

        // no fallback password for a guest, the reservation always sets a hashed one
        DB::statement('ALTER TABLE `bookings` ALTER `password` DROP DEFAULT');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement("ALTER TABLE `bookings` ALTER `password` SET DEFAULT '12345'");
        // hashed passwords can not be turned back into plain text, only the column size is restored
        DB::statement('ALTER TABLE `facilityusers` MODIFY `Password` VARCHAR(255) NOT NULL');
    }
}
