<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePmsCredentialsTable extends Migration
{
    /**
     * The credentials of the link with a PMS (docs/pms-contract.md, section 2): one per hotel and per direction.
     * "in": the PMS signs what it sends to GRMS, GRMS checks it. "out": GRMS signs what it sends to the PMS.
     * The secret is kept encrypted; it is shown once, when it is made.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pms_credentials', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->string('direction',3);
          $table->string('key_id',40)->unique();
          $table->text('secret');
          $table->boolean('active')->default(true);
          $table->timestamp('rotated_at')->nullable();
          $table->timestamp('last_used_at')->nullable();
          $table->timestamps();
          // one live credential of a direction for a hotel: a new one replaces the old (the old row is deleted)
          $table->unique(['hotel_id','direction']);
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pms_credentials');
    }
}
