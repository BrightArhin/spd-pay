<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPrintDetailsToReceipts extends Migration
{
    public function up()
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->unsignedInteger('issued_by')->nullable()->after('isEstate');
            $table->string('verification_code', 9)->nullable()->unique()->after('issued_by');
            $table->unsignedInteger('print_count')->default(0)->after('verification_code');
            $table->timestamp('last_printed_at')->nullable()->after('print_count');
        });
    }

    public function down()
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropUnique(['verification_code']);
            $table->dropColumn(['issued_by', 'verification_code', 'print_count', 'last_printed_at']);
        });
    }
}
