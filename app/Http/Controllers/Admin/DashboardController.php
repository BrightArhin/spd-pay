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
//       return $request->all();
        $from = $request->from;
        $to = $request->to;
        $bank_id = $request->bank;
        $bank_account_id = $request->bank_account_id;
        $branch = $request->branch;

        try {
            $advice = DB::table('transactions')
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
                ->whereBetween('date', [$from, $to] )
                ->where('transactions.bank_id',$bank_id)
                ->where('transactions.bank_account_id', $bank_account_id)
                ->where('transactions.is_online', $request->is_online)
                ->whereStatus('READY_FOR_ADVICE')
		->orderBy('transactions.cheque_no','asc')
                ->get();

            if(sizeof($advice) >0){
                return response()->json(['success' => ['advice' => $advice]]);
            }else{
                return response()->json(['error' => 'No data available for the search criteria']);
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }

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
