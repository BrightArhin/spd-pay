<?php

namespace App\Http\Controllers\Admin\Concerns;

use Flash;
use Illuminate\Support\Facades\DB;

/**
 * Bank branches, accounts, contacts and reference formats are added and edited on each
 * bank's setup page; the old standalone forms send users there instead.
 */
trait ManagedInBankSetup
{
    protected function toBankSetup(?string $table = null, $id = null)
    {
        $row = $table && $id ? DB::table($table)->where('id', $id)->first() : null;
        if ($row && $row->bank_id) {
            return redirect(route('admin.banks.setup', $row->bank_id) . ($row->branch_id ? '#branch-' . $row->branch_id : ''));
        }

        Flash::info('Branches, accounts, contacts and formats are managed from each bank\'s page. Open a bank to make changes.');

        return redirect(route('admin.banks.index'));
    }
}
