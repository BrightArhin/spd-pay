<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Services\AccountLedger;
use App\Support\BalanceSettings;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BalanceSettingsController extends AppBaseController
{
    public function edit()
    {
        $options = [];
        foreach (BalanceSettings::CONFIGURABLE as $type => [$key, $label, $help]) {
            $options[] = [
                'type' => $type,
                'label' => $label,
                'help' => $help,
                'enabled' => BalanceSettings::includes($type),
                'entries' => DB::table('account_balances')->where('trans_type', $type)->count(),
            ];
        }

        return view('admin.balance_settings.edit', compact('options'));
    }

    public function update(Request $request)
    {
        $changed = false;
        foreach (array_keys(BalanceSettings::CONFIGURABLE) as $type) {
            $include = $request->boolean('include.' . $type);
            if ($include !== BalanceSettings::includes($type)) {
                BalanceSettings::set($type, $include);
                $changed = true;
            }
        }

        if (!$changed) {
            Flash::info('No changes to save.');

            return redirect()->route('admin.balanceSettings.edit');
        }

        $result = AccountLedger::recalculateAll();
        Flash::success('Balance settings saved. Running balances recalculated for ' . $result['accounts'] . ' '
            . Str::plural('account', $result['accounts']) . ' (' . $result['entries'] . ' '
            . Str::plural('entry', $result['entries']) . ' updated).');

        return redirect()->route('admin.balanceSettings.edit');
    }
}
