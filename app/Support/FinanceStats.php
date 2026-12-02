<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Financial figures for the Chief Cashier / Finance dashboard.
 *
 * Expenditure = transactions (excluding cancelled), dated by cheque date.
 * Income      = receipts, dated by receipt date.
 * Cash        = latest ledger balance of each bank account (respects Balance settings).
 */
class FinanceStats
{
    /** Workflow stages before a payment leaves SPD, in order, with who is holding it. */
    public const PIPELINE = [
        'PENDING' => ['Awaiting bank allocation', 'Chief Cashier'],
        'BANK_DETAILS_ADDED' => ['Awaiting completion', 'Front desk'],
        'READY_FOR_ADVICE' => ['Ready for bank advice', 'Front desk'],
        'AWAITING' => ['Advice awaiting signatures', 'Chief Cashier / Finance'],
        'ADVICE_GENERATED' => ['Signed, not yet sent', 'Chief Cashier'],
    ];

    public const PAID = ['ADVICE_SENT', 'COMPLETED'];

    public static function overview(): array
    {
        $today = Carbon::today();
        $pipeline = self::pipeline();
        $accounts = self::bankAccounts();
        $cash = array_sum(array_column($accounts, 'balance'));
        $committed = array_sum(array_column($pipeline['stages'], 'amount'));

        return [
            'month' => self::monthToDate($today),
            'cash' => $cash,
            'committed' => $committed,
            'cover' => $committed > 0 ? $cash / $committed : null,
            'trend' => self::monthlyTrend($today, 12),
            'pipeline' => $pipeline,
            'accounts' => $accounts,
            'categories' => self::topCategories($today),
            'payees' => self::topPayees($today),
            'sources' => self::incomeSources($today),
        ];
    }

    /** Month to date vs the same days of last month, so the comparison is fair mid-month. */
    private static function monthToDate(Carbon $today): array
    {
        $start = $today->copy()->startOfMonth();
        $prevStart = $start->copy()->subMonthNoOverflow();
        $prevEnd = $prevStart->copy()->addDays(min($today->day, $prevStart->daysInMonth) - 1);

        $spent = self::expenditure($start, $today);
        $spentPrev = self::expenditure($prevStart, $prevEnd);
        $income = self::income($start, $today);
        $incomePrev = self::income($prevStart, $prevEnd);

        return [
            'label' => $start->format('F Y'),
            'short_label' => $start->format('M Y'),
            'compare_label' => $prevStart->format('j') . '–' . $prevEnd->format('j M'),
            'spent' => $spent,
            'spent_change' => self::change($spent, $spentPrev),
            'income' => $income,
            'income_change' => self::change($income, $incomePrev),
            'net' => $income - $spent,
            'payments' => self::expenditureQuery($start, $today)->count(),
        ];
    }

    private static function monthlyTrend(Carbon $today, int $months): array
    {
        $from = $today->copy()->startOfMonth()->subMonths($months - 1);
        $spent = self::expenditureQuery($from, $today)
            ->selectRaw("DATE_FORMAT(" . self::txDate() . ", '%Y-%m') as ym, SUM(transactions.amount) as total")
            ->groupBy('ym')->pluck('total', 'ym');
        $income = self::incomeQuery($from, $today)
            ->selectRaw("DATE_FORMAT(" . self::rcDate() . ", '%Y-%m') as ym, SUM(receipts.amount) as total")
            ->groupBy('ym')->pluck('total', 'ym');

        $rows = [];
        for ($m = $from->copy(); $m <= $today; $m->addMonth()) {
            $key = $m->format('Y-m');
            $rows[] = [
                'label' => $m->format('M'),
                'title' => $m->format('F Y'),
                'spent' => (float) ($spent[$key] ?? 0),
                'income' => (float) ($income[$key] ?? 0),
            ];
        }

        $max = max(1, max(array_merge(array_column($rows, 'spent'), array_column($rows, 'income'))));

        return [
            'rows' => $rows,
            'max' => $max,
            'spent_total' => array_sum(array_column($rows, 'spent')),
            'income_total' => array_sum(array_column($rows, 'income')),
        ];
    }

    private static function pipeline(): array
    {
        $byStatus = DB::table('transactions')
            ->whereIn('status', array_keys(self::PIPELINE))
            ->selectRaw('status, COUNT(*) as n, SUM(amount) as total, MIN(created_at) as oldest')
            ->groupBy('status')->get()->keyBy('status');

        $stages = [];
        foreach (self::PIPELINE as $status => [$label, $owner]) {
            $row = $byStatus[$status] ?? null;
            $stages[] = [
                'status' => $status,
                'label' => $label,
                'owner' => $owner,
                'count' => $row ? (int) $row->n : 0,
                'amount' => $row ? (float) $row->total : 0.0,
                'oldest_days' => $row && $row->oldest ? Carbon::parse($row->oldest)->diffInDays(Carbon::now()) : null,
            ];
        }

        return ['stages' => $stages, 'count' => array_sum(array_column($stages, 'count'))];
    }

    /** Each account's cash, money already committed against it, and what is left after commitments. */
    private static function bankAccounts(): array
    {
        $balances = DB::table('account_balances as ab')
            ->whereRaw('ab.id = (SELECT a2.id FROM account_balances a2 WHERE a2.bank_account = ab.bank_account ORDER BY a2.created_at DESC, a2.id DESC LIMIT 1)')
            ->pluck('ab.current_balance', 'ab.bank_account');

        $committed = DB::table('transactions')
            ->whereIn('status', array_keys(self::PIPELINE))
            ->whereNotNull('bank_account_id')
            ->groupBy('bank_account_id')
            ->selectRaw('bank_account_id, SUM(amount) as total')
            ->pluck('total', 'bank_account_id');

        $ids = $balances->keys()->merge($committed->keys())->unique();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::table('bank_accounts')
            ->leftJoin('banks', 'banks.id', '=', 'bank_accounts.bank_id')
            ->whereIn('bank_accounts.id', $ids)
            ->get(['bank_accounts.id', 'bank_accounts.account_number', 'banks.name as bank'])
            ->map(function ($a) use ($balances, $committed) {
                $balance = (float) ($balances[$a->id] ?? 0);
                $owed = (float) ($committed[$a->id] ?? 0);

                return [
                    'account' => $a->account_number,
                    'bank' => $a->bank,
                    'balance' => $balance,
                    'committed' => $owed,
                    'after' => $balance - $owed,
                ];
            })
            ->sortBy('after')->values()->all();
    }

    private static function topCategories(Carbon $today): array
    {
        $rows = self::expenditureQuery($today->copy()->subMonths(12)->addDay(), $today)
            ->leftJoin('account_types', 'account_types.id', '=', 'transactions.account_type_id')
            ->selectRaw("COALESCE(account_types.name, 'Uncategorised') as name, SUM(transactions.amount) as total")
            ->groupBy('name')->orderByDesc('total')->get();

        return self::withShares($rows, 5);
    }

    private static function topPayees(Carbon $today): array
    {
        $rows = self::expenditureQuery($today->copy()->subMonths(12)->addDay(), $today)
            ->leftJoin('payees', 'payees.id', '=', 'transactions.payee_id')
            ->selectRaw("COALESCE(payees.name, 'Unallocated') as name, SUM(transactions.amount) as total, COUNT(*) as n")
            ->groupBy('name')->orderByDesc('total')->get();

        return self::withShares($rows, 5);
    }

    private static function incomeSources(Carbon $today): array
    {
        $rows = self::incomeQuery($today->copy()->subMonths(12)->addDay(), $today)
            ->leftJoin('receipt_codes', 'receipt_codes.id', '=', 'receipts.account_code_id')
            ->selectRaw("COALESCE(receipt_codes.name, 'Other') as name, SUM(receipts.amount) as total, COUNT(*) as n")
            ->groupBy('name')->orderByDesc('total')->get();

        return self::withShares($rows, 5);
    }

    /** Top N rows plus an "Others" row, each with its share of the grand total. */
    private static function withShares(Collection $rows, int $top): array
    {
        $grand = (float) $rows->sum('total');
        $items = $rows->take($top)->map(function ($r) use ($grand) {
            return ['name' => $r->name, 'total' => (float) $r->total, 'count' => (int) ($r->n ?? 0),
                    'share' => $grand > 0 ? $r->total / $grand : 0];
        })->all();

        $rest = $rows->slice($top);
        if ($rest->isNotEmpty()) {
            $restTotal = (float) $rest->sum('total');
            $items[] = ['name' => 'Others (' . $rest->count() . ')', 'total' => $restTotal, 'count' => (int) $rest->sum('n'),
                        'share' => $grand > 0 ? $restTotal / $grand : 0, 'other' => true];
        }

        return ['items' => $items, 'total' => $grand];
    }

    private static function expenditure(Carbon $from, Carbon $to): float
    {
        return (float) self::expenditureQuery($from, $to)->sum('transactions.amount');
    }

    private static function income(Carbon $from, Carbon $to): float
    {
        return (float) self::incomeQuery($from, $to)->sum('receipts.amount');
    }

    private static function expenditureQuery(Carbon $from, Carbon $to)
    {
        return DB::table('transactions')
            ->where('transactions.status', '!=', 'CANCELLED')
            ->whereRaw(self::txDate() . ' BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()]);
    }

    private static function incomeQuery(Carbon $from, Carbon $to)
    {
        return DB::table('receipts')
            ->whereRaw(self::rcDate() . ' BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()]);
    }

    /** Payment date: the cheque date, or the day it was recorded when there is none (e.g. online). */
    public static function txDate(): string
    {
        return 'COALESCE(transactions.date, DATE(transactions.created_at))';
    }

    public static function rcDate(): string
    {
        return 'COALESCE(receipts.receipt_date, DATE(receipts.created_at))';
    }

    /** Fractional change, or null when there is nothing to compare against. */
    private static function change(float $now, float $before): ?float
    {
        return $before > 0 ? ($now - $before) / $before : null;
    }
}
