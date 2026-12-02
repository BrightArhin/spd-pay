<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateBankBranchesTable extends Migration
{

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::create('bank_branches', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('bank_id')->unsigned();
            $table->integer('branch_id')->unsigned();
            $table->timestamps();
           // $table->softDeletes();
            $table->foreign('bank_id')->references('id')->on('banks') ->onDelete('CASCADE')
                ->onUpdate('CASCADE');
            $table->foreign('branch_id')->references('id')->on('branches') ->onDelete('CASCADE')
                ->onUpdate('CASCADE');
        });
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('bank_branches');
    }
}
