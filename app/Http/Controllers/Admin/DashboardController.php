<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Models\Admin\Advice;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\ChequeRecieval;
use App\Models\Admin\Payee;
use App\Models\Admin\Transaction;
use App\Models\User;
use App\Support\FinanceStats;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends AppBaseController
{
    //

    public function index()
    {
        $total_users = User::count();
        $total_accounts = BankAccount::count();
        $total_banks = DB::table('banks')->count('*');
        $cashier_pending_transaction = Transaction::whereStatus('PENDING')->count();
        $fd_pending_transactions = Transaction::whereStatus('BANK_DETAILS_ADDED')->count();
        $ddf_approvals = Advice::whereStatus('CASHIER_SIGNED')->count();
        $cc_alerts =  Advice::whereStatus('FINANCE_SIGNED')->count();
        $cc_approvals = Advice::whereStatus('PENDING')->count();
        $total_payees = DB::table("payees")->count();
        $total_cheques_disbursed = ChequeRecieval::count();

        $role = optional(optional(auth()->user())->role)->name;
        $finance = ($role === Navigation::ADMIN || $role === Navigation::CHIEF_CASHIER || Navigation::isFinanceApprover($role))
            ? FinanceStats::overview()
            : null;

        return view('admin.dashboard.index', compact([
            'finance',
            'total_users',
            'total_banks',
            'total_payees',
            'total_accounts',
            'total_cheques_disbursed',
            'cashier_pending_transaction',
            'fd_pending_transactions',
            'ddf_approvals',
            'cc_alerts',
            'cc_approvals'
            ]));
    }

    public function genAdvice()
    {
        $advice_id = session()->get('advice_id');
        $banks = Bank::get()->pluck('name', 'id');
        return view('admin.dashboard.adviceForm', compact(['banks', 'advice_id']));
    }

    public function getBankAdvice(Request $request)
    {
        $from = $this->isoDate($request->from);
        $to = $this->isoDate($request->to) ?: $from;
        if (!$from) {
            return response()->json(['error' => 'Choose the period: the first and last cheque dates to include.']);
        }
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        if (!$request->filled('bank') || !$request->filled('bank_account_id')) {
            return response()->json(['error' => 'Choose the bank, branch and account.']);
        }

        $isOnline = $request->is_online === 'YES' ? 'YES' : 'NO';
        $waiting = DB::table('transactions')
            ->where('transactions.bank_id', $request->bank)
            ->where('transactions.bank_account_id', $request->bank_account_id)
            ->where('transactions.is_online', $isOnline)
            ->where('transactions.status', 'READY_FOR_ADVICE');

        $advice = (clone $waiting)
            ->join('payees', 'transactions.payee_id', '=', 'payees.id')
            ->join('banks', 'transactions.bank_id', '=', 'banks.id')
            ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
            ->select(
                'payees.name as payee_name',
                'payees.phone_number as phone_number',
                'payees.phone_number_2',
                'payees.phone_number_3',
                'banks.name as bank_name',
                'transactions.id',
                'transactions.cheque_no',
                'transactions.amount',
                'transactions.date',
                'transactions.status',
                'transactions.transcode as transcode',
                'bank_accounts.account_number'
            )
            ->whereBetween('transactions.date', [$from, $to])
            ->orderBy('transactions.cheque_no', 'asc')
            ->get();

        if ($advice->count()) {
            return response()->json(['success' => ['advice' => $advice]]);
        }

        $period = $from === $to ? Carbon::parse($from)->format('j M Y') : Carbon::parse($from)->format('j M Y') . ' to ' . Carbon::parse($to)->format('j M Y');
        $kind = $isOnline === 'YES' ? 'online payments' : 'cheques';
        $outside = (clone $waiting)->selectRaw('COUNT(*) as n, MIN(transactions.date) as first, MAX(transactions.date) as last')->first();
        if ($outside && $outside->n > 0) {
            $range = $outside->first === $outside->last
                ? 'dated ' . Carbon::parse($outside->first)->format('j M Y')
                : 'dated from ' . Carbon::parse($outside->first)->format('j M Y') . ' to ' . Carbon::parse($outside->last)->format('j M Y');
            $count = $outside->n == 1 ? '1 is' : $outside->n . ' are';

            return response()->json(['error' => "No {$kind} for this account are dated {$period}. {$count} waiting for advice, {$range}. Change the period to include them."]);
        }

        return response()->json(['error' => "No {$kind} for this account are waiting for advice. They appear here after the cheque number and date are added under Awaiting completion."]);
    }

    /** "2026-12-03" from the picker; anything else is treated as not chosen. */
    private function isoDate($value): ?string
    {
        $value = trim((string) $value);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $value;
    }

    public function getSMSForm(){
        $banks = Bank::get()->pluck('name', 'id');
        return view('admin.dashboard.sms-form', compact('banks'));
    }


    public function genPayeeList(Request $request){

        $date = $request->date;
        $bank_id = $request->bank;
        $bank_account_id = $request->bank_account_id;

        try {
            $advice = DB::table('transactions')
                ->join('payees', 'transactions.payee_id', '=', 'payees.id')
                ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
                ->select(
                    'payees.name as payee_name',
                    'payees.phone_number as phone_number',
                    'transactions.amount',
                    'transactions.cheque_no as cheque_no',
                    'transactions.date'
                )
                ->where('date', $date)
                ->where('transactions.bank_id',$bank_id)
                ->where('transactions.bank_account_id', $bank_account_id)
                ->get(5);

            if(sizeof($advice) >0){
                return response()->json(['success' => ['advice' => $advice]]);
            }else{
                return response()->json(['error' => 'No data available for the search criteria']);
            }

        } catch (\Exception $exception) {

        }
    }
}
