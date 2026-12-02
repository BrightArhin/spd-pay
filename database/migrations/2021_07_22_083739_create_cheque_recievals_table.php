<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class CreateChequeRecievalsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cheque_recievals', function (Blueprint $table) {
            $table->increments('id');
            $table->string('recipient_name');
            $table->integer('phone_number')->nullable();
            $table->string('receipt_number');
            $table->string('transcode')->unique();
            $table->date('date_received')->default(Carbon::now());
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cheque_recievals');
    }
}
