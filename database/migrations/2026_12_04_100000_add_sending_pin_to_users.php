<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 4-digit PIN, set by the administrator, that a user enters to email a bank advice to the bank. */
class AddSendingPinToUsers extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sending_pin')->nullable();
            $table->timestamp('sending_pin_set_at')->nullable();
            $table->unsignedInteger('sending_pin_set_by')->nullable();
            $table->unsignedTinyInteger('sending_pin_failures')->default(0);
            $table->timestamp('sending_pin_locked_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['sending_pin', 'sending_pin_set_at', 'sending_pin_set_by', 'sending_pin_failures', 'sending_pin_locked_at']);
        });
    }
}
