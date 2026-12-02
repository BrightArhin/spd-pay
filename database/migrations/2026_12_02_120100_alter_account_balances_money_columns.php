<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * prev_balance was FLOAT and current_balance DOUBLE, which store money inexactly
 * (e.g. 0.1 + 0.2). Store both as exact decimals like the amount column.
 */
class AlterAccountBalancesMoneyColumns extends Migration
{
    public function up()
    {
        Schema::table('account_balances', function (Blueprint $table) {
            $table->decimal('prev_balance', 15, 2)->default(0)->change();
            $table->decimal('current_balance', 15, 2)->default(0)->change();
        });
    }

    public function down()
    {
        Schema::table('account_balances', function (Blueprint $table) {
            $table->float('prev_balance')->change();
            $table->double('current_balance')->change();
        });
    }
}
