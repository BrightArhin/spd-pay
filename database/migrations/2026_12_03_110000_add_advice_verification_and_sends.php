<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bank advice security: a verification code printed (with a QR code) on each advice letter,
 * and a record of every copy emailed to a bank, with the file's fingerprint (SHA-256).
 */
class AddAdviceVerificationAndSends extends Migration
{
    public function up()
    {
        Schema::table('advices', function (Blueprint $table) {
            $table->string('verification_code', 20)->nullable()->unique();
        });

        Schema::create('advice_sends', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('advice_id')->unsigned();
            $table->integer('user_id')->unsigned()->nullable();
            $table->text('recipients');
            $table->text('copied_to')->nullable();
            $table->char('document_hash', 64)->index();
            $table->string('file_path');
            $table->timestamps();
            $table->foreign('advice_id')->references('id')->on('advices')->onDelete('cascade');
        });

        // These addresses were written into the code; keep copying them until the admin changes it.
        if (Schema::hasTable('settings') && !DB::table('settings')->where('key', 'advice.copy_to')->exists()) {
            DB::table('settings')->insert([
                'key' => 'advice.copy_to',
                'value' => "kwekuoduguan.williams@cocobod.gh\nabena.kuranchie@cocobod.gh",
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('advice_sends');
        Schema::table('advices', function (Blueprint $table) {
            $table->dropUnique(['verification_code']);
            $table->dropColumn('verification_code');
        });
        DB::table('settings')->where('key', 'advice.copy_to')->delete();
    }
}
