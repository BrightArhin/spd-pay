<?php

namespace App\Support;

use Illuminate\Support\Str;

class Usage
{
    /** Tables that point at a branch, as table => branch column. */
    private const BRANCH_COLUMNS = [
        'bank_accounts' => 'branch_id', 'contacts' => 'branch_id', 'references' => 'branch_id',
        'p_v__numbers' => 'branch_id', 'transactions' => 'branch_id', 'advices' => 'branch_id',
        'receipts' => 'branch', 'account_balances' => 'branch', 'bank_branches' => 'branch_id',
    ];

    /**
     * Whether anything at all still refers to a branch. Branch records may only be deleted when
     * this is false: bank_accounts.branch_id cascades, so a delete would silently drop accounts.
     */
    public static function branchReferenced(int $branchId): bool
    {
        foreach (self::BRANCH_COLUMNS as $table => $column) {
            if (\Illuminate\Support\Facades\DB::table($table)->where($column, $branchId)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** What one bank has recorded against one of its branches, for "can't remove" messages. */
    public static function bankBranchCounts(int $bankId, int $branchId): array
    {
        $db = function ($table) { return \Illuminate\Support\Facades\DB::table($table); };

        return [
            'account' => $db('bank_accounts')->where(['bank_id' => $bankId, 'branch_id' => $branchId])->count(),
            'reference format' => $db('references')->where(['bank_id' => $bankId, 'branch_id' => $branchId])->count(),
            'PV format' => $db('p_v__numbers')->where(['bank_id' => $bankId, 'branch_id' => $branchId])->count(),
            'transaction' => $db('transactions')->where(['bank_id' => $bankId, 'branch_id' => $branchId])->count(),
            'advice' => $db('advices')->where(['bank_id' => $bankId, 'branch_id' => $branchId])->count(),
            'receipt' => $db('receipts')->where(['bank' => $bankId, 'branch' => $branchId])->count(),
            'balance entry' => $db('account_balances')->where(['bank' => $bankId, 'branch' => $branchId])->count(),
        ];
    }
    /** ['account' => 2, 'PV format' => 1, 'transaction' => 0] => "2 accounts, 1 PV format" (zero counts dropped). */
    public static function describe(array $counts): string
    {
        return collect($counts)->filter()->map(function ($n, $noun) {
            return $n . ' ' . Str::plural($noun, $n);
        })->implode(', ');
    }
}
