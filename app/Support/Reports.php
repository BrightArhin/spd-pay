<?php

namespace App\Support;

use App\Models\Admin\BankAccount;
use App\Models\Admin\FinancialYear;
use App\Models\User;
use App\Services\AccountLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The three finance reports behind the single Reports page. Every report returns the same
 * shape, so one view, one Excel export and one print layout serve them all:
 *
 *   title, subtitle, columns [key => [label, kind]], rows, totals [key => pesewas],
 *   count, kpis [[label, value, kind]], groupLabel
 *
 * Money is carried as integer pesewas end to end; only the view and export format it.
 */
class Reports
{
    public const TYPES = [
        'payments' => ['label' => 'Payments', 'icon' => 'payments', 'roles' => null],
        'receipts' => ['label' => 'Receipts', 'icon' => 'request_page', 'roles' => [Navigation::FRONT_DESK, Navigation::PETTY_CASHIER]],
        'balances' => ['label' => 'Bank balances', 'icon' => 'account_balance_wallet', 'roles' => [Navigation::CHIEF_CASHIER, Navigation::FRONT_DESK]],
    ];

    public const PAYMENT_STATUSES = [
        'paid' => 'Paid (advice sent or collected)',
        'in_progress' => 'In progress',
        'all' => 'All except cancelled',
    ];

    public const GROUPS = [
        'payments' => ['detail' => 'Every payment', 'bank' => 'By bank', 'type' => 'By account type', 'payee' => 'By payee'],
        'receipts' => ['detail' => 'Every receipt', 'bank' => 'By bank', 'code' => 'By receipt code'],
    ];

    /** Rows per page on screen; totals, print and Excel always cover every matching row. */
    public const PER_PAGE_OPTIONS = [25, 50, 100];
    public const PER_PAGE = 25;

    /** Upper bound for the print view, which lists every row on one page. */
    public const PRINT_LIMIT = 5000;

    /** Report types this user may run (Admin sees all). */
    public static function typesFor(?User $user): array
    {
        $role = optional(optional($user)->role)->name;

        return array_filter(self::TYPES, function ($type) use ($role) {
            return $role === Navigation::ADMIN || $type['roles'] === null || in_array($role, $type['roles'], true);
        });
    }

    /** Normalises query-string filters; anything invalid falls back to a default. */
    public static function filters(array $input, string $type): array
    {
        $str = function ($key) use ($input) {
            return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
        };
        $id = function ($key) use ($str) {
            return ctype_digit($str($key)) ? (int) $str($key) : null;
        };
        $date = function ($key) use ($str) {
            try {
                return $str($key) !== '' ? Carbon::parse($str($key))->toDateString() : null;
            } catch (\Throwable $e) {
                return null;
            }
        };

        $from = $date('from');
        $to = $date('to');
        // A brand-new visit (no period chosen at all) defaults to this month.
        if (!array_key_exists('from', $input) && !array_key_exists('to', $input)) {
            $from = Carbon::today()->startOfMonth()->toDateString();
            $to = Carbon::today()->toDateString();
        }
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $groups = self::GROUPS[$type] ?? [];

        return [
            'from' => $from,
            'to' => $to,
            'date' => $date('date') ?: Carbon::today()->toDateString(),
            'bank' => $id('bank'),
            'account' => $id('account'),
            'account_type' => $id('account_type'),
            'code' => $id('code'),
            'status' => array_key_exists($str('status'), self::PAYMENT_STATUSES) ? $str('status') : 'paid',
            'group' => array_key_exists($str('group'), $groups) ? $str('group') : 'detail',
            // Keyword search over the report's visible columns; it narrows totals and exports too.
            'q' => mb_substr(trim(preg_replace('/\s+/u', ' ', $str('q'))), 0, 100),
        ];
    }

    public static function run(string $type, array $f): array
    {
        switch ($type) {
            case 'receipts':
                return self::receipts($f);
            case 'balances':
                return self::balances($f);
            default:
                return self::payments($f);
        }
    }

    // ------------------------------------------------------------------ Payments

    private static function payments(array $f): array
    {
        $date = FinanceStats::txDate();
        $q = DB::table('transactions')
            ->leftJoin('payees', 'payees.id', '=', 'transactions.payee_id')
            ->leftJoin('banks', 'banks.id', '=', 'transactions.bank_id')
            ->leftJoin('bank_accounts', 'bank_accounts.id', '=', 'transactions.bank_account_id')
            ->leftJoin('account_types', 'account_types.id', '=', 'transactions.account_type_id')
            ->leftJoin('account_subs', 'account_subs.id', '=', 'transactions.account_sub_id');

        if ($f['status'] === 'paid') {
            $q->whereIn('transactions.status', FinanceStats::PAID);
        } elseif ($f['status'] === 'in_progress') {
            $q->whereNotIn('transactions.status', array_merge(FinanceStats::PAID, ['CANCELLED']));
        } else {
            $q->where('transactions.status', '!=', 'CANCELLED');
        }
        self::period($q, $date, $f);
        if ($f['bank']) $q->where('transactions.bank_id', $f['bank']);
        if ($f['account']) $q->where('transactions.bank_account_id', $f['account']);
        if ($f['account_type']) $q->where('transactions.account_type_id', $f['account_type']);

        $cents = 'CAST(ROUND(transactions.amount * 100) AS SIGNED)';
        $title = ['detail' => 'Payments', 'bank' => 'Payments by bank', 'type' => 'Payments by account type', 'payee' => 'Payments by payee'][$f['group']];

        if ($f['group'] !== 'detail') {
            $label = [
                'bank' => "COALESCE(banks.name, 'Bank not allocated')",
                'type' => "COALESCE(account_types.name, 'Uncategorised')",
                'payee' => "COALESCE(payees.name, 'Payee not recorded')",
            ][$f['group']];

            return self::grouped($q, $label, $cents, $title, self::paymentSubtitle($f),
                ['bank' => 'Bank', 'type' => 'Account type', 'payee' => 'Payee'][$f['group']], 'Payments', $f['q']);
        }

        $rows = $q->selectRaw("$date as day, payees.name as payee, banks.name as bank, bank_accounts.account_number as account,
                account_types.name as type, account_subs.name as sub, transactions.cheque_no, transactions.is_online,
                transactions.transcode as pv, transactions.narration, transactions.status, $cents as amount")
            ->orderBy('day')->orderBy('transactions.id')->get();

        $columns = ['day' => ['Date', 'date'], 'payee' => ['Payee', 'text']];
        if (!$f['bank']) $columns['bank'] = ['Bank', 'text'];
        if (!$f['account']) $columns['account'] = ['Account no.', 'mono'];
        $columns += ['category' => [$f['account_type'] ? 'Description' : 'Category', 'text'], 'ref' => ['Cheque no.', 'mono']];
        if ($f['status'] !== 'paid') $columns['status'] = ['Status', 'status'];
        $columns['amount'] = ['Amount', 'money'];

        $rows = $rows->map(function ($r) use ($f) {
            $r->ref = $r->cheque_no ?: ($r->is_online === 'YES' ? 'Online' : '');
            // Account type and sub-category read as one: "Operations · Fuel".
            $r->category = implode(' · ', array_filter([$f['account_type'] ? null : $r->type, $r->sub]));
            $r->amount = (int) $r->amount;
            return (array) $r;
        });
        $rows = self::search($rows, $f['q'], $columns);

        $total = $rows->sum('amount');

        return [
            'title' => $title,
            'subtitle' => self::paymentSubtitle($f),
            'columns' => $columns,
            'rows' => $rows->all(),
            'totals' => ['amount' => $total],
            'count' => $rows->count(),
            'kpis' => [
                [$f['status'] === 'paid' ? 'Total paid' : 'Total', $total, 'money'],
                ['Payments', $rows->count(), 'number'],
                ['Payees', $rows->pluck('payee')->filter()->unique()->count(), 'number'],
                ['Largest payment', (int) $rows->max('amount'), 'money'],
            ],
        ];
    }

    private static function paymentSubtitle(array $f): string
    {
        $parts = [self::periodText($f)];
        if ($f['bank']) $parts[] = DB::table('banks')->where('id', $f['bank'])->value('name');
        if ($f['account']) $parts[] = 'Account ' . DB::table('bank_accounts')->where('id', $f['account'])->value('account_number');
        if ($f['account_type']) $parts[] = DB::table('account_types')->where('id', $f['account_type'])->value('name');
        if ($f['status'] !== 'paid') $parts[] = self::PAYMENT_STATUSES[$f['status']];
        $parts[] = self::searchText($f);

        return implode(' · ', array_filter($parts));
    }

    // ------------------------------------------------------------------ Receipts

    private static function receipts(array $f): array
    {
        $date = FinanceStats::rcDate();
        $q = DB::table('receipts')
            ->leftJoin('receipt_codes', 'receipt_codes.id', '=', 'receipts.account_code_id')
            ->leftJoin('banks', 'banks.id', '=', 'receipts.bank')
            ->leftJoin('bank_accounts', 'bank_accounts.id', '=', 'receipts.bank_account');

        self::period($q, $date, $f);
        if ($f['bank']) $q->where('receipts.bank', $f['bank']);
        if ($f['account']) $q->where('receipts.bank_account', $f['account']);
        if ($f['code']) $q->where('receipts.account_code_id', $f['code']);

        $cents = 'CAST(ROUND(receipts.amount * 100) AS SIGNED)';
        $title = ['detail' => 'Receipts', 'bank' => 'Receipts by bank', 'code' => 'Receipts by receipt code'][$f['group']];

        if ($f['group'] !== 'detail') {
            $label = [
                'bank' => "COALESCE(banks.name, 'Bank not recorded')",
                'code' => "COALESCE(CONCAT(receipt_codes.name, ' (', receipt_codes.account_code, ')'), 'No receipt code')",
            ][$f['group']];

            return self::grouped($q, $label, $cents, $title, self::receiptSubtitle($f),
                ['bank' => 'Bank', 'code' => 'Receipt code'][$f['group']], 'Receipts', $f['q']);
        }

        $rows = $q->selectRaw("$date as day, receipts.receipt_number as number, receipts.payee as payer,
                receipt_codes.name as code_name, receipt_codes.account_code as code, banks.name as bank,
                bank_accounts.account_number as account, receipts.payment_mode, receipts.cheque_no,
                receipts.narration, $cents as amount")
            ->orderBy('day')->orderBy('receipts.id')->get();

        $columns = ['day' => ['Date', 'date'], 'number' => ['Receipt no.', 'mono'], 'payer' => ['Received from', 'text']];
        if (!$f['code']) $columns['code_label'] = ['Receipt code', 'text'];
        if (!$f['bank']) $columns['bank'] = ['Bank', 'text'];
        if (!$f['account']) $columns['account'] = ['Account no.', 'mono'];
        $columns += ['mode' => ['Mode', 'text'], 'narration' => ['Narration', 'text'], 'amount' => ['Amount', 'money']];

        $rows = $rows->map(function ($r) {
            $r->code_label = trim(($r->code_name ?? '') . ($r->code ? " ({$r->code})" : ''));
            $r->mode = $r->payment_mode === 'CHEQUE' ? 'Cheque' . ($r->cheque_no ? ' ' . $r->cheque_no : '') : ($r->payment_mode === 'CASH' ? 'Cash' : '');
            $r->amount = (int) $r->amount;
            return (array) $r;
        });
        $rows = self::search($rows, $f['q'], $columns);

        $total = $rows->sum('amount');
        $cash = $rows->where('payment_mode', 'CASH')->sum('amount');

        return [
            'title' => $title,
            'subtitle' => self::receiptSubtitle($f),
            'columns' => $columns,
            'rows' => $rows->all(),
            'totals' => ['amount' => $total],
            'count' => $rows->count(),
            'kpis' => [
                ['Total received', $total, 'money'],
                ['Receipts', $rows->count(), 'number'],
                ['By cheque', $total - $cash, 'money'],
                ['In cash', $cash, 'money'],
            ],
        ];
    }

    private static function receiptSubtitle(array $f): string
    {
        $parts = [self::periodText($f)];
        if ($f['bank']) $parts[] = DB::table('banks')->where('id', $f['bank'])->value('name');
        if ($f['account']) $parts[] = 'Account ' . DB::table('bank_accounts')->where('id', $f['account'])->value('account_number');
        if ($f['code']) {
            $code = DB::table('receipt_codes')->where('id', $f['code'])->first();
            if ($code) $parts[] = "{$code->name} ({$code->account_code})";
        }
        $parts[] = self::searchText($f);

        return implode(' · ', array_filter($parts));
    }

    // ------------------------------------------------------------------ Bank balances

    /** Daily cash book: per account, balance b/f, the day's counted receipts and payments, balance c/d. */
    private static function balances(array $f): array
    {
        $day = Carbon::parse($f['date']);

        $ids = DB::table('account_balances')->where('created_at', '<=', $day->copy()->endOfDay())
            ->distinct()->pluck('bank_account');
        $accounts = BankAccount::with(['bank', 'branch'])->whereIn('id', $ids)
            ->when($f['bank'], function ($q, $bank) { $q->where('bank_id', $bank); })
            ->when($f['account'], function ($q, $account) { $q->where('id', $account); })
            ->get()
            ->sortBy(function ($a) { return strtolower(optional($a->bank)->name . ' ' . $a->account_number); });

        $rows = [];
        foreach ($accounts as $account) {
            $s = AccountLedger::dailySummary($account->id, $day);
            $rows[] = [
                'bank' => optional($account->bank)->name,
                'branch' => optional($account->branch)->name,
                'account' => $account->account_number,
                'bf' => $s['bf'], 'receipts' => $s['receipts'], 'payments' => $s['payments'], 'cd' => $s['cd'],
            ];
        }

        $columns = [
            'bank' => ['Bank', 'text'], 'branch' => ['Branch', 'text'], 'account' => ['Account no.', 'mono'],
            'bf' => ['Balance b/f', 'money'], 'receipts' => ['Receipts', 'money'],
            'payments' => ['Payments', 'money'], 'cd' => ['Balance c/d', 'money'],
        ];
        $rows = self::search(collect($rows), $f['q'], $columns);
        $totals = [];
        foreach (['bf', 'receipts', 'payments', 'cd'] as $k) {
            $totals[$k] = (int) $rows->sum($k);
        }

        $year = self::financialYear($day);
        $subtitle = 'As at ' . $day->format('j F Y') . ($year ? " · {$year} financial year" : '');
        if ($f['bank']) $subtitle .= ' · ' . DB::table('banks')->where('id', $f['bank'])->value('name');
        if ($f['q'] !== '') $subtitle .= ' · ' . self::searchText($f);

        return [
            'title' => 'Daily cash book balances',
            'subtitle' => $subtitle,
            'columns' => $columns,
            'rows' => $rows->all(),
            'totals' => $totals,
            'count' => $rows->count(),
            'kpis' => [
                ['Balance b/f', $totals['bf'], 'money'],
                ['Receipts', $totals['receipts'], 'money'],
                ['Payments', $totals['payments'], 'money'],
                ['Balance c/d', $totals['cd'], 'money'],
            ],
        ];
    }

    private static function financialYear(Carbon $day): ?string
    {
        $years = FinancialYear::where('start', '<=', $day->year)->where('end', '>=', $day->year)->get();
        $year = $years->firstWhere('end', $day->year) ?: $years->first();

        return $year ? "{$year->start}/{$year->end}" : null;
    }

    // ------------------------------------------------------------------ Shared

    private static function grouped($q, string $label, string $cents, string $title, string $subtitle, string $groupLabel, string $countLabel, string $search = ''): array
    {
        $rows = $q->selectRaw("$label as label, COUNT(*) as n, SUM($cents) as amount")
            ->groupBy(DB::raw($label))->orderByDesc('amount')->get()
            ->map(function ($r) {
                return ['label' => $r->label, 'n' => (int) $r->n, 'amount' => (int) $r->amount];
            });

        // Shares stay relative to the whole report, so a search shows each match's true weight.
        $all = $rows->sum('amount');
        $rows = $rows->map(function ($r) use ($all) {
            $r['share'] = $all ? round($r['amount'] / $all * 100, 1) : 0;
            return $r;
        });
        $columns = ['label' => [$groupLabel, 'text'], 'n' => [$countLabel, 'number'], 'share' => ['Share', 'share'], 'amount' => ['Amount', 'money']];
        $rows = self::search($rows, $search, $columns);
        $total = $rows->sum('amount');

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => $columns,
            'rows' => $rows->all(),
            'totals' => ['n' => $rows->sum('n'), 'amount' => $total],
            'count' => $rows->count(),
            'kpis' => [
                ['Total', $total, 'money'],
                [$countLabel, $rows->sum('n'), 'number'],
                [$groupLabel . 's', $rows->count(), 'number'],
                ['Largest', $rows->first()['label'] ?? '—', 'text'],
            ],
        ];
    }

    private static function period($q, string $dateExpr, array $f): void
    {
        if ($f['from']) $q->whereRaw("$dateExpr >= ?", [$f['from']]);
        if ($f['to']) $q->whereRaw("$dateExpr <= ?", [$f['to']]);
    }

    /**
     * Keeps rows whose visible columns contain every search word (case-insensitive).
     * Values are matched as displayed (12,500.00 · 02 Dec 2026 · Advice Sent) and raw (12500.00 · 2026-12-02).
     */
    public static function search(Collection $rows, string $q, array $columns): Collection
    {
        $words = array_filter(explode(' ', mb_strtolower(trim($q))), 'strlen');
        if (!$words) {
            return $rows->values();
        }

        return $rows->filter(function (array $row) use ($words, $columns) {
            $haystack = mb_strtolower(implode(' ', self::searchableValues($row, $columns)));
            foreach ($words as $word) {
                if (mb_strpos($haystack, $word) === false) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private static function searchableValues(array $row, array $columns): array
    {
        $values = [];
        foreach ($columns as $key => [, $kind]) {
            $value = $row[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            switch ($kind) {
                case 'money':
                    $values[] = number_format((int) $value / 100, 2);
                    $values[] = number_format((int) $value / 100, 2, '.', '');
                    break;
                case 'date':
                    $values[] = (string) $value;
                    $values[] = Carbon::parse($value)->format('d M Y');
                    break;
                case 'status':
                    $values[] = str_replace('_', ' ', (string) $value);
                    break;
                default:
                    $values[] = (string) $value;
            }
        }

        return $values;
    }

    private static function searchText(array $f): ?string
    {
        return $f['q'] !== '' ? 'Matching “' . $f['q'] . '”' : null;
    }

    private static function periodText(array $f): string
    {
        $fmt = function ($d) { return Carbon::parse($d)->format('j M Y'); };
        if ($f['from'] && $f['to']) {
            return $f['from'] === $f['to'] ? $fmt($f['from']) : $fmt($f['from']) . ' – ' . $fmt($f['to']);
        }
        if ($f['from']) return 'From ' . $fmt($f['from']);
        if ($f['to']) return 'Up to ' . $fmt($f['to']);

        return 'All time';
    }
}
