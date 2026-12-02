<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Signatures belong to users (not roles). Each user has at most one active signature;
 * replaced signatures are kept so advice already signed with them still renders.
 * Advice records who signed, with which signature, and when.
 */
class CreateUserSignaturesTable extends Migration
{
    public function up()
    {
        Schema::create('user_signatures', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->unsigned();
            $table->string('file_path');
            $table->boolean('is_active')->default(true);
            $table->integer('uploaded_by')->unsigned()->nullable();
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['user_id', 'is_active']);
        });

        Schema::table('advices', function (Blueprint $table) {
            $table->integer('cc_user_id')->unsigned()->nullable();
            $table->integer('cc_signature_id')->unsigned()->nullable();
            $table->timestamp('cc_signed_at')->nullable();
            $table->integer('dd_user_id')->unsigned()->nullable();
            $table->integer('dd_signature_id')->unsigned()->nullable();
            $table->timestamp('dd_signed_at')->nullable();
        });

        $this->importLegacySignatures();
    }

    public function down()
    {
        Schema::table('advices', function (Blueprint $table) {
            $table->dropColumn(['cc_user_id', 'cc_signature_id', 'cc_signed_at', 'dd_user_id', 'dd_signature_id', 'dd_signed_at']);
        });
        Schema::dropIfExists('user_signatures');
    }

    /**
     * The old table held one signature per role (id 1 = Deputy Director Finance, id 2 = Chief Cashier).
     * Copy each to its owner only when exactly one user holds that role, so nothing is guessed.
     */
    private function importLegacySignatures(): void
    {
        if (!Schema::hasTable('signatures')) {
            return;
        }

        $legacy = [1 => ['Deputy Director Finance', 'Accounts Manager'], 2 => ['Chief Cashier']];
        foreach ($legacy as $legacyId => $roles) {
            $row = DB::table('signatures')->where('id', $legacyId)->first();
            if (!$row || !$row->file_path || !Storage::disk('public')->exists('uploads/' . $row->file_path)) {
                continue;
            }

            $users = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
                ->whereIn('roles.name', $roles)->pluck('users.id');
            if ($users->count() !== 1) {
                continue;
            }

            $target = 'signatures/' . $users->first() . '/' . $row->file_path;
            Storage::disk('local')->put($target, Storage::disk('public')->get('uploads/' . $row->file_path));
            DB::table('user_signatures')->insert([
                'user_id' => $users->first(), 'file_path' => $target, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
