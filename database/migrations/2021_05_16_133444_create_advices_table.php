<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAdvicesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('advices', function (Blueprint $table) {
            $table->increments('id');
            $table->date('advice_date')->nullable();
            $table->string('reference')->nullable();
            $table->integer('bank_id')->unsigned();
            $table->integer('bank_account_id')->unsigned();
            $table->integer('branch_id')->unsigned();
            $table->date('from_date');
            $table->date('to_date');
            $table->enum('status', ['PENDING','FINANCE_SIGNED','CASHIER_SIGNED', 'SMS_SENT']);
            $table->timestamps();
            $table->integer('cashier_sign_id')->unsigned()->nullable();
            $table->string('cc_signature')->nullable();
            $table->string('cc_name')->nullable();
            $table->string('cc_role')->nullable();
            $table->string('dd_role')->nullable();
            $table->integer('director_sign_id')->unsigned()->nullable();
            $table->string('dd_signature')->nullable();
            $table->string('dd_name')->nullable();
            $table->foreign('bank_id')->references('id')->on('banks');
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts');
          //  $table->foreign('branch_id')->references('id')->on('branches');
//            $table->foreign('cashier_sign_id')->references('id')->on('signatures');
//            $table->foreign('director_sign_id')->references('id')->on('signatures');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('advices');
    }
}
