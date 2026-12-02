<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateSettingsTable extends Migration
{
    public function up()
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('key')->unique();
            $table->string('value')->nullable();
            $table->timestamps();
        });

        // Defaults preserve the existing behaviour: everything counts towards the balance.
        $now = now();
        DB::table('settings')->insert([
            ['key' => 'balance.include_interest', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'balance.include_charges', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'balance.include_receipts', 'value' => '1', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('settings');
    }
}
