<?php

use App\Models\Admin\ChequeRecieval;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The date a cheque was collected was never saved, so every collection got the column's default,
 * which had been fixed to the day the table was created (22 July 2021).
 *
 * - The default is removed: the application now always saves the date.
 * - Collections that carry the old default get the day they were recorded (created_at). One
 *   genuinely recorded on 22 July 2021 is left alone. Nothing else is changed.
 */
class FixChequeCollectionDates extends Migration
{
    public function up()
    {
        // MySQL 5.7 can't default a DATE to "today"; the application sets it instead.
        DB::statement('ALTER TABLE cheque_recievals MODIFY date_received DATE NULL DEFAULT NULL');

        ChequeRecieval::repairDefaultDates();
    }

    public function down()
    {
        // The corrected dates are kept: putting the wrong ones back would serve no purpose.
        DB::statement("ALTER TABLE cheque_recievals MODIFY date_received DATE NOT NULL DEFAULT '" . ChequeRecieval::OLD_DEFAULT_DATE . "'");
    }
}
