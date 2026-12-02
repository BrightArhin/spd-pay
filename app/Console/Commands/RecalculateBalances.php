<?php

namespace App\Console\Commands;

use App\Services\AccountLedger;
use App\Support\BalanceSettings;
use Illuminate\Console\Command;

class RecalculateBalances extends Command
{
    protected $signature = 'balances:recalculate {--dry-run : Report entries whose stored balances are wrong without changing them}';

    protected $description = 'Replay every bank account ledger and correct stored running balances';

    public function handle()
    {
        $flags = collect(BalanceSettings::inclusion())->map(function ($on, $type) {
            return $type . '=' . ($on ? 'counted' : 'excluded');
        })->implode(', ');
        $this->line("Inclusion rules: {$flags}");

        $dryRun = (bool) $this->option('dry-run');
        $result = AccountLedger::recalculateAll($dryRun);

        $verb = $dryRun ? 'would change' : 'changed';
        $this->info("Accounts checked: {$result['accounts']}. Entries {$verb}: {$result['entries']}.");

        return 0;
    }
}
