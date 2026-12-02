<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateTransactionsTable extends Migration
{

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::create('transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('transcode')->nullable();
            $table->string('ad_ref')->nullable();
            $table->integer('payee_id')->unsigned()->nullable();
            $table->integer('bank_id')->unsigned()->nullable();
            $table->integer('bank_account_id')->unsigned()->nullable();
            $table->integer('branch_id')->unsigned()->nullable();
            $table->integer('account_type_id')->unsigned()->nullable();
            $table->integer('account_sub_id')->unsigned()->nullable();
            $table->integer('pv_id')->unsigned()->nullable();
            $table->string('cheque_no')->nullable();
            $table->string('narration')->nullable();
            $table->decimal('amount',15,2)->nullable();
            $table->date('date')->nullable();
            $table->date('v_date')->nullable();
            $table->integer('user_id')->unsigned();
            $table->enum('status', ['PENDING','BANK_DETAILS_ADDED','READY_FOR_ADVICE','ADVICE_GENERATED','AWAITING', 'ADVICE_SENT', 'COMPLETED','CANCELLED']);
            $table->string('file_path')->nullable();
            $table->timestamp('advice_created_at')->nullable();
            $table->timestamps();

            $table->foreign('payee_id')->references('id')->on('payees');
            $table->foreign('bank_id')->references('id')->on('banks');
            $table->foreign('branch_id')->references('id')->on('branches');
            $table->foreign('bank_account_id')->references('id')->on('bank_accounts');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('account_type_id')->references('id')->on('account_types');
            $table->foreign('account_sub_id')->references('id')->on('account_subs');
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('transactions');
    }
}
