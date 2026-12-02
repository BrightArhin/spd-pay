<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReceiptsTable extends Migration
{

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('receipt_number');
            $table->integer('last_increment')->nullable();
            $table->integer('account_code_id')->unsigned();
            $table->integer('account_balance_id')->unsigned();
            $table->string('payee');
            $table->decimal('amount',15,2);
            $table->string('amount_in_words')->nullable();
            $table->string('narration')->nullable();
            $table->integer('bank')->unsigned()->nullable();
            $table->integer('branch')->unsigned()->nullable();
            $table->integer('bank_account')->unsigned()->nullable();
            $table->enum('payment_mode', ['CHEQUE', 'CASH'])->nullable();
            $table->integer('cheque_no')->nullable();
            $table->date('receipt_date')->nullable();
            $table->timestamps();
            $table->foreign('bank_account')->references('id')->on('bank_accounts');
            $table->foreign('bank')->references('id')->on('banks');
            $table->foreign('branch')->references('id')->on('branches');
            $table->foreign('account_code_id')->references('id')->on('receipt_codes');
            $table->foreign('account_balance_id')->references('id')->on('account_balances');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('receipts');
    }
}
