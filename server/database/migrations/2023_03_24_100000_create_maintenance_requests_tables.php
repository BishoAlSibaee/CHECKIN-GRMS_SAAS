<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMaintenanceRequestsTables extends Migration
{
    /**
     * The maintenance requests a hotel sends to the maintenance team of the platform (the installers), their history and their photos (docs/maintenance.md).
     *
     * @return void
     */
    public function up()
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          // the room is optional: a fault can be of the whole hotel (the network, the server)
          $table->integer('room_id',false,true)->nullable();
          $table->integer('room_number')->nullable();
          // hardware | software
          $table->string('category',20);
          // normal | urgent
          $table->string('priority',20)->default('normal');
          $table->text('description');
          // under_study | assigned | in_progress | needs_parts | done | cancelled | reopened
          $table->string('status',20)->default('under_study');
          $table->string('technician',100)->nullable();
          $table->string('created_by_name',120);
          $table->integer('created_by_employee_id',false,true)->nullable();
          $table->timestamp('closed_at')->nullable();
          $table->timestamps();
          $table->index(['hotel_id','status']);
        });

        // every change of a request: who, when, from which state to which
        Schema::create('maintenance_request_events', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->integer('request_id',false,true);
          $table->foreign('request_id')->references('id')->on('maintenance_requests')->onDelete('cascade');
          // created | status | technician | priority | note | photo
          $table->string('kind',20);
          // hotel_user | installer
          $table->string('actor_type',20);
          $table->string('actor_name',120);
          $table->integer('actor_id',false,true)->nullable();
          $table->string('from_value',100)->nullable();
          $table->string('to_value',100)->nullable();
          $table->text('note')->nullable();
          $table->timestamp('created_at')->useCurrent();
          $table->index('request_id');
        });

        Schema::create('maintenance_request_photos', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->integer('request_id',false,true);
          $table->foreign('request_id')->references('id')->on('maintenance_requests')->onDelete('cascade');
          $table->string('path');
          $table->string('mime',40);
          $table->integer('size',false,true);
          $table->timestamp('created_at')->useCurrent();
          $table->index('request_id');
        });
    }

    /**
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('maintenance_request_photos');
        Schema::dropIfExists('maintenance_request_events');
        Schema::dropIfExists('maintenance_requests');
    }
}
