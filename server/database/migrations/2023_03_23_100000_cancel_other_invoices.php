<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An invoice that the reception added to a room can be cancelled for any reason (the invoice stays in the table, with who cancelled it, when and why).
 */
class CancelOtherInvoices extends Migration
{
    public function up()
    {
        Schema::table('otherinvoices', function (Blueprint $table) {
            $table->boolean('Cancelled')->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->integer('cancelled_by')->nullable();
            $table->string('cancel_reason', 200)->nullable();
        });
    }

    public function down()
    {
        Schema::table('otherinvoices', function (Blueprint $table) {
            $table->dropColumn(['Cancelled', 'cancelled_at', 'cancelled_by', 'cancel_reason']);
        });
    }
}
