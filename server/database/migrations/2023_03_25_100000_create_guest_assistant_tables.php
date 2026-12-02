<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The assistant of the guest app (docs/guest-assistant.md): the settings of the hotel, the conversations and their messages.
 * The model remembers nothing between two requests: the history kept here is sent to it again with each new message.
 */
class CreateGuestAssistantTables extends Migration
{
    public function up()
    {
        Schema::table('projectsvariables', function (Blueprint $table) {
            // the service is optional for a hotel (and its cost is the hotel's)
            $table->boolean('AssistantActive')->default(0);
            // what the guest may ask about the hotel (gym, restaurant, breakfast time...): free text, in the languages of the hotel
            $table->text('AssistantInfo')->nullable();
            // the messages one booking may send to the assistant in one day
            $table->unsignedSmallInteger('AssistantDailyLimit')->default(40);
        });

        Schema::create('assistant_conversations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('hotel_id',false,true);
            $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
            $table->integer('booking_id',false,true);
            $table->integer('room_number')->nullable();
            $table->timestamp('last_at')->nullable();
            $table->timestamps();
            $table->index(['hotel_id','booking_id','last_at']);
        });

        Schema::create('assistant_messages', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('hotel_id',false,true);
            $table->foreign('hotel_id')->references('id')->on('hotels')->onDelete('cascade');
            $table->integer('conversation_id',false,true);
            $table->foreign('conversation_id')->references('id')->on('assistant_conversations')->onDelete('cascade');
            // user | assistant
            $table->string('role',12);
            // text: a message of the guest or the final answer | tool: the model asks for a tool | result: the answer to it
            $table->string('kind',8);
            // the content blocks exactly as the model sees them
            $table->longText('content');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cached_tokens')->default(0);
            $table->timestamps();
            $table->index(['conversation_id','id']);
            $table->index(['hotel_id','created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('assistant_messages');
        Schema::dropIfExists('assistant_conversations');
        Schema::table('projectsvariables', function (Blueprint $table) {
            $table->dropColumn(['AssistantActive', 'AssistantInfo', 'AssistantDailyLimit']);
        });
    }
}
