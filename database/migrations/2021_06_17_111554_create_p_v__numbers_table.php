<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePVNumbersTable extends Migration
{

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('p_v__numbers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->integer('increment')->default(0)->nullable();
            $table->integer('branch_id')->unsigned();
            $table->integer('bank_id')->unsigned();
            $table->timestamps();
            $table->foreign('branch_id')->references('id')->on('branches');
            $table->foreign('bank_id')->references('id')->on('banks');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('p_v__numbers');
    }
}
