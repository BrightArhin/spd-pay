<?php

namespace App\Services;

use App\Models\Admin\Account_Balance;
use App\Support\BalanceSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for bank account balances.
 *
 * Every account_balances row is a ledger entry. Running balances (prev_balance /
 * current_balance) are always derived by replaying an account's entries in
 * chronological order, applying the configurable inclusion rules
 * (see BalanceSettings). All arithmetic is done in pesewas (integers).
 */
class AccountLedger
{
    public const INITIAL_DEPOSIT = 'INITIAL DEPOSIT';

    /** trans_type => +1 (credit) / -1 (debit). INITIAL DEPOSIT sets the balance instead. */
    public const SIGNS = [
        'FUNDS_TRANSFER' => 1,
        'TRANSFER_CREDIT' => 1,
        'INTEREST' => 1,
        'RECEIPTS' => 1,
        'CHARGES' => -1,
        'TRANSFER_DEBIT' => -1,
        'ADVICE_PAYMENTS' => -1,
    ];

    /**
     * The names users see for each trans_type: [label, pill tone, what it means].
     * Stored codes never change; only these labels do.
     */
    public const LABELS = [
        self::INITIAL_DEPOSIT => ['Opening balance', 'green', 'Sets the account balance to this amount'],
        'FUNDS_TRANSFER' => ['Transfer in', 'green', 'Money moved into this account'],
        'TRANSFER_CREDIT' => ['Transfer in', 'green', 'Money moved into this account'],
        'INTEREST' => ['Interest', 'green', 'Interest paid by the bank'],
        'RECEIPTS' => ['Receipts', 'green', 'Money received and receipted by SPD'],
        'CHARGES' => ['Bank charges', 'red', 'Fees and charges taken by the bank'],
        'TRANSFER_DEBIT' => ['Other payment', 'red', 'Money paid out that is not on a bank advice'],
        'ADVICE_PAYMENTS' => ['Advice payments', 'red', 'Paid out on a bank advice'],
    ];

    /** Types offered on the New entry form, in display order. */
    public const MANUAL_TYPES = [self::INITIAL_DEPOSIT, 'FUNDS_TRANSFER', 'INTEREST', 'RECEIPTS', 'CHARGES', 'TRANSFER_DEBIT'];

    public static function label(?string $type): string
    {
        return self::LABELS[$type][0] ?? ucwords(strtolower(str_replace('_', ' ', (string) $type)));
    }

    public static function tone(?string $type): string
    {
        return self::LABELS[$type][1] ?? 'neutral';
    }

    /** trans_type => [label, tone], for the table pills in datatables_js. */
    public static function pills(): array
    {
        return array_map(function ($l) { return [$l[0], $l[1]]; }, self::LABELS);
    }

    /**
     * Pure replay of ledger entries.
     *
     * @param iterable $entries objects/arrays with trans_type and amount, in chronological order
     * @param array $included trans_type => bool for configurable types (missing = included)
     * @return array one row per entry: ['prev' => int, 'current' => int, 'counted' => bool, 'delta' => int] (pesewas)
     */
    public static function replay(iterable $entries, array $included, int $opening = 0): array
    {
        $balance = $opening;
        $rows = [];

        foreach ($entries as $entry) {
            $type = data_get($entry, 'trans_type');
            $amount = self::toPesewas(data_get($entry, 'amount'));
            $prev = $balance;
            $counted = $included[$type] ?? true;

            if (!$counted) {
                $delta = 0;
            } elseif ($type === self::INITIAL_DEPOSIT) {
                // Opening balance: the account balance becomes this amount.
                $balance = $amount;
                $delta = $balance - $prev;
            } elseif (isset(self::SIGNS[$type])) {
                $delta = self::SIGNS[$type] * $amount;
                $balance += $delta;
            } else {
                // Unknown types never move the balance.
                $counted = false;
                $delta = 0;
            }

            $rows[] = ['prev' => $prev, 'current' => $balance, 'counted' => $counted, 'delta' => $delta];
        }

        return $rows;
    }

    /**
     * Record a new ledger entry and bring the account's running balances up to date.
     */
    public static function post(array $attributes): Account_Balance
    {
        return DB::transaction(function () use ($attributes) {
            self::lockAccount($attributes['bank_account']);

            $entry = new Account_Balance();
            $entry->fill($attributes);
            $entry->prev_balance = 0;
            $entry->current_balance = 0;
            $entry->save();

            self::recalculate($attributes['bank_account']);

            return $entry->refresh();
        });
    }

    /**
     * Replay one account and persist any running balance that differs.
     *
     * @return int number of entries whose stored balances changed
     */
    public static function recalculate(int $bankAccountId, bool $dryRun = false): int
    {
        $work = function () use ($bankAccountId, $dryRun) {
            if (!$dryRun) {
                self::lockAccount($bankAccountId);
            }

            $entries = self::entriesQuery($bankAccountId)->get(['id', 'trans_type', 'amount', 'prev_balance', 'current_balance']);
            $rows = self::replay($entries, BalanceSettings::inclusion());
            $changed = 0;

            foreach ($entries as $i => $entry) {
                if (self::toPesewas($entry->prev_balance) === $rows[$i]['prev']
                    && self::toPesewas($entry->current_balance) === $rows[$i]['current']) {
                    continue;
                }
                $changed++;
                if (!$dryRun) {
                    DB::table('account_balances')->where('id', $entry->id)->update([
                        'prev_balance' => self::toDecimal($rows[$i]['prev']),
                        'current_balance' => self::toDecimal($rows[$i]['current']),
                    ]);
                }
            }

            return $changed;
        };

        return $dryRun ? $work() : DB::transaction($work);
    }

    /**
     * @return array ['accounts' => int, 'entries' => int changed]
     */
    public static function recalculateAll(bool $dryRun = false): array
    {
        $accounts = DB::table('account_balances')->distinct()->pluck('bank_account');
        $changed = 0;
        foreach ($accounts as $accountId) {
            $changed += self::recalculate((int) $accountId, $dryRun);
        }

        return ['accounts' => $accounts->count(), 'entries' => $changed];
    }

    /**
     * Daily cash book figures for one account.
     *
     * @return array ['bf' => int, 'receipts' => int, 'payments' => int, 'cd' => int] (pesewas)
     */
    public static function dailySummary(int $bankAccountId, CarbonInterface $day): array
    {
        $start = $day->copy()->startOfDay();
        $end = $day->copy()->endOfDay();
        $entries = self::entriesQuery($bankAccountId)->where('created_at', '<=', $end)->get(['trans_type', 'amount', 'created_at']);
        $rows = self::replay($entries, BalanceSettings::inclusion());

        $bf = 0;
        $receipts = 0;
        $payments = 0;
        foreach ($entries as $i => $entry) {
            if ($entry->created_at < $start) {
                $bf = $rows[$i]['current'];
                continue;
            }
            // Opening balances are not movements; their effect shows in the closing balance.
            if (!$rows[$i]['counted'] || $entry->trans_type === self::INITIAL_DEPOSIT) {
                continue;
            }
            if ($rows[$i]['delta'] >= 0) {
                $receipts += $rows[$i]['delta'];
            } else {
                $payments -= $rows[$i]['delta'];
            }
        }

        $cd = $rows ? end($rows)['current'] : 0;

        return ['bf' => $bf, 'receipts' => $receipts, 'payments' => $payments, 'cd' => $cd];
    }

    public static function toPesewas($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public static function toDecimal(int $pesewas): string
    {
        return number_format($pesewas / 100, 2, '.', '');
    }

    private static function entriesQuery(int $bankAccountId)
    {
        return Account_Balance::where('bank_account', $bankAccountId)->orderBy('created_at')->orderBy('id');
    }

    /** Serialises writes per account so concurrent postings cannot read a stale balance. */
    private static function lockAccount(int $bankAccountId): void
    {
        DB::table('bank_accounts')->where('id', $bankAccountId)->lockForUpdate()->first();
    }
}
