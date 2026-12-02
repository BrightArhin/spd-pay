<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountBalancesTable extends Migration
{

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('account_balances', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('prev_balance');
            $table->enum('trans_type', ['INITIAL DEPOSIT','FUNDS_TRANSFER','INTEREST','CHARGES','RECEIPTS','ADVICE_PAYMENTS','TRANSFER_DEBIT','TRANSFER_CREDIT']);
            $table->decimal('amount',15,2);
            $table->longText('description')->nullable();
            $table->double('current_balance');
            $table->integer('bank_account')->unsigned();
            $table->integer('bank')->unsigned()->nullable();
            $table->integer('branch')->unsigned()->nullable();
            $table->foreign('bank_account')->references('id')->on('bank_accounts');
            $table->foreign('bank')->references('id')->on('banks');
            $table->foreign('branch')->references('id')->on('branches');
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
        Schema::drop('account_balances');
    }
}
