<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Which ledger entry types count towards account balances.
 * Interest, charges and receipts are configurable; all other types always count.
 */
class BalanceSettings
{
    /** trans_type => [setting key, label, help text] */
    public const CONFIGURABLE = [
        'INTEREST' => ['balance.include_interest', 'Interest', 'Interest credited by the bank'],
        'CHARGES' => ['balance.include_charges', 'Bank charges', 'Fees and charges debited by the bank'],
        'RECEIPTS' => ['balance.include_receipts', 'Receipts', 'Money received and receipted by SPD'],
    ];

    public static function includes(string $transType): bool
    {
        if (!isset(self::CONFIGURABLE[$transType])) {
            return true;
        }

        return (bool) (int) Setting::get(self::CONFIGURABLE[$transType][0], '1');
    }

    /** @return array trans_type => bool, for AccountLedger::replay() */
    public static function inclusion(): array
    {
        $flags = [];
        foreach (array_keys(self::CONFIGURABLE) as $type) {
            $flags[$type] = self::includes($type);
        }

        return $flags;
    }

    public static function set(string $transType, bool $include): void
    {
        Setting::put(self::CONFIGURABLE[$transType][0], $include ? '1' : '0');
    }
}
