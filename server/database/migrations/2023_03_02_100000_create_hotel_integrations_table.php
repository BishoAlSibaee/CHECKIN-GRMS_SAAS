<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHotelIntegrationsTable extends Migration
{
    /**
     * The accounts of the outside services a hotel uses. A column that is empty means
     * "use the account of the whole installation" (see config/services.php).
     * Secrets are stored encrypted.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hotel_integrations', function (Blueprint $table) {
          $table->increments('id');
          $table->integer('hotel_id',false,true);
          $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
          $table->unique('hotel_id');

          // which channels send the guest his password, a hotel may turn one off
          $table->boolean('sms_enabled')->default(true);
          $table->boolean('otp_enabled')->default(true);

          // SMS to the guest
          $table->string('sms_url')->nullable();
          $table->string('sms_sender',30)->nullable();
          $table->text('sms_token')->nullable();
          // text of the message, {hotel} and {password} are replaced
          $table->text('sms_template')->nullable();

          // door locks
          $table->string('tuya_client_id')->nullable();
          $table->text('tuya_client_secret')->nullable();

          // one time codes by WhatsApp
          $table->text('authentica_key')->nullable();

          $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hotel_integrations');
    }
}
