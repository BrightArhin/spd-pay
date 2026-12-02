<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Summary metric cards shown above list pages. Registered as a view composer
 * (see AppServiceProvider), so controllers stay unchanged.
 */
class PageMetrics
{
    /** view name => metric builder method */
    public const VIEWS = [
        'admin.transactions.index' => 'transactions',
        'admin.advice.index' => 'advice',
        'admin.receipts.index' => 'receipts',
        'admin.cheque_recievals.index' => 'chequeCollection',
        'admin.account__balances.index' => 'accountBalances',
        'admin.payees.index' => 'payees',
        'admin.bank_accounts.index' => 'bankAccounts',
        'admin.banks.index' => 'banks',
        'admin.users.index' => 'users',
        'admin.dashboard.pend_trans' => 'cashierQueue',
        'admin.dashboard.f_pend_trans' => 'frontDeskQueue',
        'admin.dashboard.cc_pen_index' => 'chiefCashierSignOff',
        'admin.dashboard.ddf_index' => 'financeSignOff',
        'admin.dashboard.ccindex' => 'readyToSend',
        'admin.audit' => 'audit',
    ];

    public static function forView(string $view): array
    {
        $method = self::VIEWS[$view] ?? null;

        return $method ? self::$method() : [];
    }

    private static function transactions(): array
    {
        $live = DB::table('transactions')->where('status', '!=', 'CANCELLED');
        $month = (clone $live)->where('created_at', '>=', self::monthStart());
        $inProgress = (clone $live)->whereNotIn('status', ['ADVICE_SENT', 'COMPLETED'])->count();

        return [
            self::money('Total value', (clone $live)->sum('amount'), 'payments', number_format((clone $live)->count()) . ' transactions, excl. cancelled'),
            self::money('This month', (clone $month)->sum('amount'), 'calendar_month', number_format((clone $month)->count()) . ' recorded since ' . self::monthStart()->format('j M')),
            self::count('In progress', $inProgress, 'pending_actions', 'Not yet sent to the bank', $inProgress > 0),
            self::count('Completed', (clone $live)->whereIn('status', ['ADVICE_SENT', 'COMPLETED'])->count(), 'task_alt', 'Advice sent or cheque collected'),
        ];
    }

    private static function advice(): array
    {
        $byStatus = DB::table('advices')->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $awaitingCc = (int) ($byStatus['PENDING'] ?? 0);
        $awaitingFinance = (int) ($byStatus['CASHIER_SIGNED'] ?? 0);

        return [
            self::count('Bank advice', $byStatus->sum(), 'inventory_2', 'All advice generated'),
            self::count('Awaiting Chief Cashier', $awaitingCc, 'draw', 'Not yet signed', $awaitingCc > 0),
            self::count('Awaiting Finance', $awaitingFinance, 'approval', 'Signed by the Chief Cashier', $awaitingFinance > 0),
            self::count('Fully signed', (int) ($byStatus['FINANCE_SIGNED'] ?? 0) + (int) ($byStatus['SMS_SENT'] ?? 0), 'verified', 'Ready to send or already sent'),
        ];
    }

    private static function receipts(): array
    {
        $all = DB::table('receipts');
        $month = (clone $all)->where('receipt_date', '>=', self::monthStart()->toDateString());

        return [
            self::money('Total received', (clone $all)->sum('amount'), 'savings', number_format((clone $all)->count()) . ' receipts issued'),
            self::money('This month', (clone $month)->sum('amount'), 'calendar_month', number_format((clone $month)->count()) . ' receipts since ' . self::monthStart()->format('j M')),
            self::money('By cheque', (clone $all)->where('payment_mode', 'CHEQUE')->sum('amount'), 'request_quote', number_format((clone $all)->where('payment_mode', 'CHEQUE')->count()) . ' receipts'),
            self::money('In cash', (clone $all)->where('payment_mode', 'CASH')->sum('amount'), 'payments', number_format((clone $all)->where('payment_mode', 'CASH')->count()) . ' receipts'),
        ];
    }

    private static function chequeCollection(): array
    {
        $all = DB::table('cheque_recievals');
        $awaiting = DB::table('transactions')->where('status', 'ADVICE_SENT')->count();

        return [
            self::count('Cheques collected', (clone $all)->count(), 'payments', 'All time'),
            self::count('This month', (clone $all)->where('date_received', '>=', self::monthStart()->toDateString())->count(), 'calendar_month', 'Since ' . self::monthStart()->format('j M')),
            self::count('Today', (clone $all)->whereDate('date_received', Carbon::today())->count(), 'today', Carbon::today()->format('l, j M')),
            self::count('Awaiting collection', $awaiting, 'schedule', 'Advice sent, cheque not yet collected', $awaiting > 0),
        ];
    }

    private static function accountBalances(): array
    {
        $accountIds = DB::table('account_balances')->distinct()->pluck('bank_account');
        $combined = 0;
        foreach ($accountIds as $accountId) {
            // Chronologically last entry carries the account's current balance.
            $combined += (float) DB::table('account_balances')->where('bank_account', $accountId)
                ->orderBy('created_at', 'desc')->orderBy('id', 'desc')->value('current_balance');
        }

        $month = DB::table('account_balances')->where('created_at', '>=', self::monthStart());
        $counted = BalanceSettings::inclusion();
        $excluded = collect($counted)->filter(function ($on) { return !$on; })->keys()
            ->map(function ($type) { return strtolower(BalanceSettings::CONFIGURABLE[$type][1]); });

        return [
            self::money('Combined balance', $combined, 'account_balance_wallet',
                $excluded->isEmpty() ? 'Latest balance of each account' : 'Excludes ' . $excluded->implode(', ')),
            self::count('Accounts tracked', $accountIds->count(), 'account_balance', 'With at least one entry'),
            self::money('Receipts this month', (clone $month)->where('trans_type', 'RECEIPTS')->sum('amount'), 'south_west',
                $counted['RECEIPTS'] ? 'Credited from receipts' : 'Recorded, not counted in balances'),
            self::money('Advice payments this month', (clone $month)->where('trans_type', 'ADVICE_PAYMENTS')->sum('amount'), 'north_east', 'Debited for bank advice'),
        ];
    }
    private static function payees(): array
    {
        $byType = DB::table('payees')->select('type', DB::raw('count(*) as n'))->groupBy('type')->pluck('n', 'type');

        return [
            self::count('Payees', $byType->sum(), 'groups', 'Everyone SPD can pay'),
            self::count('Staff', (int) ($byType['STAFF'] ?? 0), 'badge', 'SPD employees'),
            self::count('Companies & organisations', (int) ($byType['COMPANY'] ?? 0) + (int) ($byType['ORGANIZATION'] ?? 0), 'domain', 'Suppliers and institutions'),
            self::count('Individuals', (int) ($byType['INDIVIDUAL'] ?? 0), 'person', 'Non-staff individuals'),
        ];
    }

    private static function bankAccounts(): array
    {
        $accounts = DB::table('bank_accounts');

        return [
            self::count('Bank accounts', (clone $accounts)->count(), 'account_balance', 'Accounts SPD pays from'),
            self::count('Banks', (clone $accounts)->distinct()->count('bank_id'), 'apartment', 'Holding at least one account'),
            self::count('Branches', (clone $accounts)->distinct()->count('branch_id'), 'location_on', 'Where accounts are held'),
        ];
    }

    private static function banks(): array
    {
        return [
            self::count('Banks', DB::table('banks')->count(), 'apartment', 'Banks on record'),
            self::count('Bank branches', DB::table('bank_branches')->count(), 'location_on', 'Across all banks'),
            self::count('Bank accounts', DB::table('bank_accounts')->count(), 'account_balance', 'Accounts SPD pays from'),
        ];
    }

    private static function users(): array
    {
        $byRole = DB::table('users')->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->select('roles.name', DB::raw('count(*) as n'))->groupBy('roles.name')->pluck('n', 'name');
        $approvers = (int) ($byRole[Navigation::CHIEF_CASHIER] ?? 0);
        foreach (Navigation::FINANCE_APPROVERS as $name) {
            $approvers += (int) ($byRole[$name] ?? 0);
        }

        return [
            self::count('Users', $byRole->sum(), 'group', 'With access to SPD PAY'),
            self::count('Administrators', (int) ($byRole[Navigation::ADMIN] ?? 0), 'admin_panel_settings', 'Full access'),
            self::count('Approvers', $approvers, 'approval', 'Chief Cashier and Finance'),
            self::count('Joined this month', DB::table('users')->where('created_at', '>=', self::monthStart())->count(), 'person_add', 'Since ' . self::monthStart()->format('j M')),
        ];
    }

    private static function audit(): array
    {
        $since = Carbon::now()->subDays(30);
        $top = DB::table('audits')->where('audits.created_at', '>=', $since)->whereNotNull('user_id')
            ->join('users', 'users.id', '=', 'audits.user_id')
            ->select('users.name', DB::raw('count(*) as n'))->groupBy('users.name')
            ->orderByDesc('n')->first();

        return [
            self::count('Today', DB::table('audits')->where('created_at', '>=', Carbon::today())->count(), 'today', 'Changes recorded today'),
            self::count('Last 7 days', DB::table('audits')->where('created_at', '>=', Carbon::today()->subDays(6))->count(), 'date_range', 'Changes this week'),
            self::count('Deletions', DB::table('audits')->where('event', 'deleted')->where('created_at', '>=', $since)->count(), 'delete_outline', 'In the last 30 days'),
            ['label' => 'Most active', 'value' => $top ? $top->name : '—', 'full' => $top ? $top->name : null,
                'icon' => 'person_search', 'hint' => $top ? number_format($top->n) . ' changes in 30 days' : 'No activity in 30 days', 'attention' => false],
        ];
    }

    private static function cashierQueue(): array
    {
        return self::transactionQueue('PENDING');
    }

    private static function frontDeskQueue(): array
    {
        return self::transactionQueue('BANK_DETAILS_ADDED');
    }

    private static function transactionQueue(string $status): array
    {
        $queue = DB::table('transactions')->where('status', $status);
        $count = (clone $queue)->count();
        $oldest = (clone $queue)->min('created_at');

        return [
            self::count('Waiting', $count, 'pending_actions', 'Transactions in this queue', $count > 0),
            self::money('Value', (clone $queue)->sum('amount'), 'payments', 'Total of waiting transactions'),
            self::text('Oldest item', $oldest ? Carbon::parse($oldest)->diffForHumans(null, true) : '—', 'schedule',
                $oldest ? 'Since ' . Carbon::parse($oldest)->format('j M Y') : 'Nothing waiting'),
        ];
    }

    private static function chiefCashierSignOff(): array
    {
        return self::adviceQueue('PENDING');
    }

    private static function financeSignOff(): array
    {
        return self::adviceQueue('CASHIER_SIGNED');
    }

    private static function readyToSend(): array
    {
        return self::adviceQueue('FINANCE_SIGNED');
    }

    private static function adviceQueue(string $status): array
    {
        $queue = DB::table('advices')->where('status', $status);
        $count = (clone $queue)->count();
        $oldest = (clone $queue)->min('created_at');

        return [
            self::count('Waiting', $count, 'pending_actions', 'Bank advice in this queue', $count > 0),
            self::count('By cheque', (clone $queue)->where('is_online', 'NO')->count(), 'request_quote', 'Paper cheque advice'),
            self::count('Online', (clone $queue)->where('is_online', 'YES')->count(), 'language', 'Online transfer advice'),
            self::text('Oldest item', $oldest ? Carbon::parse($oldest)->diffForHumans(null, true) : '—', 'schedule',
                $oldest ? 'Since ' . Carbon::parse($oldest)->format('j M Y') : 'Nothing waiting'),
        ];
    }

    private static function monthStart(): Carbon
    {
        return Carbon::now()->startOfMonth();
    }

    private static function count(string $label, $value, string $icon, string $hint, bool $attention = false): array
    {
        return ['label' => $label, 'value' => number_format((int) $value), 'full' => null,
                'icon' => $icon, 'hint' => $hint, 'attention' => $attention];
    }

    private static function money(string $label, $value, string $icon, string $hint): array
    {
        $value = (float) $value;
        $abs = abs($value);
        if ($abs >= 1e9) {
            $short = number_format($value / 1e9, 2) . 'B';
        } elseif ($abs >= 1e6) {
            $short = number_format($value / 1e6, 2) . 'M';
        } else {
            $short = number_format($value, 2);
        }

        return ['label' => $label, 'value' => $short, 'unit' => 'GH¢', 'full' => 'GH¢ ' . number_format($value, 2),
                'icon' => $icon, 'hint' => $hint, 'attention' => false];
    }

    private static function text(string $label, string $value, string $icon, string $hint): array
    {
        return ['label' => $label, 'value' => $value, 'full' => null, 'icon' => $icon, 'hint' => $hint, 'attention' => false];
    }
}
