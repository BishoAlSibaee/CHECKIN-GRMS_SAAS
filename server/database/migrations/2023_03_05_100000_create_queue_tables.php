<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQueueTables extends Migration
{
    /**
     * failed_jobs keeps the jobs that failed for good (php artisan queue:failed, queue:retry).
     * jobs is only used when QUEUE_CONNECTION=database (no Redis).
     *
     * @return void
     */
    public function up()
    {
        Schema::create('failed_jobs', function (Blueprint $table) {
          $table->id();
          $table->string('uuid')->unique();
          $table->text('connection');
          $table->text('queue');
          $table->longText('payload');
          $table->longText('exception');
          $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('jobs', function (Blueprint $table) {
          $table->bigIncrements('id');
          $table->string('queue')->index();
          $table->longText('payload');
          $table->unsignedTinyInteger('attempts');
          $table->unsignedInteger('reserved_at')->nullable();
          $table->unsignedInteger('available_at');
          $table->unsignedInteger('created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('failed_jobs');
    }
}
