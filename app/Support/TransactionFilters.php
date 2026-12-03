<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Filters for the transactions table. They arrive as filter[...] with every table request,
 * so the on-screen list, Excel/CSV exports and Print all show the same rows.
 */
class TransactionFilters
{
    public const STATUSES = [
        'PENDING' => 'Pending',
        'BANK_DETAILS_ADDED' => 'Details added',
        'READY_FOR_ADVICE' => 'Ready for advice',
        'AWAITING' => 'Awaiting',
        'ADVICE_GENERATED' => 'Advice generated',
        'ADVICE_SENT' => 'Advice sent',
        'COMPLETED' => 'Completed',
        'CANCELLED' => 'Cancelled',
    ];

    public const PAYEE_TYPES = ['STAFF' => 'Staff', 'COMPANY' => 'Company', 'INDIVIDUAL' => 'Individual', 'ORGANIZATION' => 'Organisation'];
    public const PAYMENT = ['cheque' => 'Cheque', 'online' => 'Online'];
    public const ESTATE = ['yes' => 'Estate only', 'no' => 'Exclude estate'];

    private const IDS = ['bank_id', 'bank_account_id', 'account_type_id', 'account_sub_id', 'user_id'];
    private const DATES = ['cheque_from', 'cheque_to', 'voucher_from', 'voucher_to', 'recorded_from', 'recorded_to'];

    /** Keeps only valid filter values; anything unknown or malformed is dropped. */
    public static function normalise($input): array
    {
        $input = is_array($input) ? $input : [];
        $f = [];

        $statuses = isset($input['status']) ? (array) $input['status'] : [];
        $statuses = array_values(array_intersect(array_keys(self::STATUSES), array_filter($statuses, 'is_string')));
        if ($statuses) $f['status'] = $statuses;

        foreach (self::IDS as $key) {
            if (isset($input[$key]) && is_string($input[$key]) && ctype_digit($input[$key])) $f[$key] = (int) $input[$key];
        }
        foreach (['payee_type' => self::PAYEE_TYPES, 'payment' => self::PAYMENT, 'estate' => self::ESTATE] as $key => $allowed) {
            if (isset($input[$key]) && is_string($input[$key]) && array_key_exists($input[$key], $allowed)) $f[$key] = $input[$key];
        }
        foreach (self::DATES as $key) {
            if (isset($input[$key]) && is_string($input[$key]) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $input[$key], $m)
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                $f[$key] = $input[$key];
            }
        }
        foreach (['amount_min', 'amount_max'] as $key) {
            if (isset($input[$key]) && is_string($input[$key]) && is_numeric($input[$key]) && $input[$key] >= 0) $f[$key] = round((float) $input[$key], 2);
        }

        // A reversed range still means "between these two".
        foreach ([['cheque_from', 'cheque_to'], ['voucher_from', 'voucher_to'], ['recorded_from', 'recorded_to'], ['amount_min', 'amount_max']] as [$lo, $hi]) {
            if (isset($f[$lo], $f[$hi]) && $f[$lo] > $f[$hi]) [$f[$lo], $f[$hi]] = [$f[$hi], $f[$lo]];
        }

        return $f;
    }

    public static function apply(Builder $q, array $f): Builder
    {
        $t = $q->getModel()->getTable();

        if (!empty($f['status'])) $q->whereIn("$t.status", $f['status']);
        foreach (self::IDS as $key) {
            if (isset($f[$key])) $q->where("$t.$key", $f[$key]);
        }
        if (isset($f['payee_type'])) {
            $q->whereHas('payee', function ($p) use ($f) { $p->where('type', $f['payee_type']); });
        }
        if (isset($f['payment'])) $q->where("$t.is_online", $f['payment'] === 'online' ? 'YES' : 'NO');
        if (isset($f['estate'])) $q->where("$t.isEstate", $f['estate'] === 'yes' ? 1 : 0);

        if (isset($f['cheque_from'])) $q->whereDate("$t.date", '>=', $f['cheque_from']);
        if (isset($f['cheque_to'])) $q->whereDate("$t.date", '<=', $f['cheque_to']);
        if (isset($f['voucher_from'])) $q->whereDate("$t.v_date", '>=', $f['voucher_from']);
        if (isset($f['voucher_to'])) $q->whereDate("$t.v_date", '<=', $f['voucher_to']);
        if (isset($f['recorded_from'])) $q->whereDate("$t.created_at", '>=', $f['recorded_from']);
        if (isset($f['recorded_to'])) $q->whereDate("$t.created_at", '<=', $f['recorded_to']);
        if (isset($f['amount_min'])) $q->where("$t.amount", '>=', $f['amount_min']);
        if (isset($f['amount_max'])) $q->where("$t.amount", '<=', $f['amount_max']);

        return $q;
    }

    /** Choices for the filter panel. */
    public static function options(): array
    {
        return [
            'statuses' => self::STATUSES,
            'banks' => DB::table('banks')->orderBy('name')->pluck('name', 'id'),
            'accounts' => DB::table('bank_accounts')->leftJoin('banks', 'banks.id', '=', 'bank_accounts.bank_id')
                ->orderBy('banks.name')->orderBy('bank_accounts.account_number')
                ->get(['bank_accounts.id', 'bank_accounts.bank_id', 'bank_accounts.account_number', 'banks.name as bank']),
            'accountTypes' => DB::table('account_types')->orderBy('name')->pluck('name', 'id'),
            'accountSubs' => DB::table('account_subs')->orderBy('name')->get(['id', 'name', 'account_type_id']),
            'users' => DB::table('users')->whereIn('id', DB::table('transactions')->select('user_id')->distinct())->orderBy('name')->pluck('name', 'id'),
            'payeeTypes' => self::PAYEE_TYPES,
            'payment' => self::PAYMENT,
            'estate' => self::ESTATE,
        ];
    }
}
