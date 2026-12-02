<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\AccountType;
use App\Models\Admin\Bank;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        $banks = Bank::get()->pluck('name', 'id');
        $account_type = AccountType::get()->pluck('name', 'id');
        return view('admin.dashboard.summary', compact(['banks', 'account_type']));
    }

    public function report_form(){
        $banks = Bank::get()->pluck('name', 'id');
        $account_type = AccountType::get()->pluck('name', 'id');
        return view('admin.dashboard.r_summary', compact(['banks', 'account_type']));
    }

    public function bankReport(Request $request)
    {

        return response()->json(['success' => $request->all()]);
        $from = $request->from;
        $to = $request->to;
        $bank_id = $request->bank_id;

        try {
            $transaction = DB::table('transactions')
                ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                ->select('banks.name', DB::raw('SUM(transactions.amount) as total_amount'))
                ->groupBy('banks.name')
                ->where('transactions.bank_id', '=', $bank_id)
                ->whereBetween('transactions.date', [$from, $to])
                ->get();
            return response()->json(['success' => ['transaction' => $transaction]]);
        } catch (Exception $exception) {
            return response()->json(['error' => $exception->getMessage()]);
        }


    }

    public function sumAmounts(Request $request)
    {
        $from = $request->from;
        $to = $request->to;
        $final_amount = DB::table('transactions')
            ->select(DB::raw('SUM(transactions.amount) as total_amount'))
            ->whereBetween('transactions.date', [$from, $to])
            ->get();

        return response()->json(['sum_amount' => $final_amount]);
    }


    public function generic(Request $request)
    {
//     return response()->json(['success'=>$request->all()]);
        $from = $request->from;
        $to = $request->to;
        try {
            $query = DB::table('transactions');
        if($request->bank_id == 'all'){

            $result_query = $query->join('banks', 'transactions.bank_id', '=', 'banks.id')
                ->select(
                    'banks.name as bank',
                    DB::raw('SUM(transactions.amount) as amount'))
                ->groupBy('banks.name')
                 ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });


            if ($from != null && $to != null) {
                $result_query->whereBetween('transactions.date', [$from, $to]);
            }
            $results = $result_query->get();

            $sum = $this->findSum($results);


            if (sizeof($results) > 0) {
                return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'all']]);
            } else {
                return response()->json(['error' => 'No records found for the search criteria']);
            }

        }
            elseif ($request->bank_id == null && $request->account_type_id == null && $request->bank_account_id == null) {
                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                    ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
                    ->join('account_types', 'transactions.account_type_id', '=', 'account_types.id')
                    ->join('account_subs', 'transactions.account_sub_id', '=', 'account_subs.id')
                    ->select('payees.name as payee_name',
                        'banks.name as bank',
                        'bank_accounts.account_number',
                        'account_types.name as at',
                        'account_subs.name as asub',
                        'transactions.amount',
		        'transactions.date',
                        'transactions.cheque_no'
                    )
                   ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });	
                  
                if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }

                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'sixth']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            } elseif ($request->account_type_id == null && $request->bank_account_id == null) {
                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
                    ->join('account_types', 'transactions.account_type_id', '=', 'account_types.id')
                    ->join('account_subs', 'transactions.account_sub_id', 'account_subs.id')
                    ->select(
                        'payees.name as payee_name',
                        'bank_accounts.account_number',
                        'transactions.amount as amount',
                        'account_types.name as act',
                        'account_subs.name  as asub',
			'transactions.date',
                        'transactions.cheque_no'
                    )
                    ->where('transactions.bank_id', $request->bank_id)
                     ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });
                if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'first']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->bank_id == null && $request->bank_account_id == null) {

                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                    ->join('account_subs', 'transactions.account_sub_id', '=', 'account_subs.id')
                    ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
                    ->select(
                        'account_subs.name as asub',
                        'payees.name as payee_name',
                        'banks.name as bank',
                        'bank_accounts.account_number',
                        'transactions.amount as amount',
                        'transactions.date',
                        'transactions.cheque_no'
                    )
                    ->where('transactions.account_type_id', $request->account_type_id)
                     ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    }); 
  	       if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }

                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'third']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->account_type_id == null) {
                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('account_types', 'transactions.account_type_id', '=', 'account_types.id')
                    ->join('account_subs', 'transactions.account_sub_id', '=', 'account_subs.id')
                    ->select(
                        'payees.name as payee_name',
                        'account_types.name as at',
                        'account_subs.name as asub',
                        'transactions.amount as amount',
                        'transactions.date',
                        'transactions.cheque_no'
                    )
                    ->where('transactions.bank_id', $request->bank_id)
                    ->where('transactions.bank_account_id', $request->bank_account_id)
                     ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });
                     
	   if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'second']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->bank_account_id == null) {
                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('account_subs', 'transactions.account_sub_id', '=', 'account_subs.id')
                    ->join('account_types', 'transactions.account_type_id', '=', 'account_types.id')
                    ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                    ->join('bank_accounts', 'transactions.bank_account_id', 'bank_accounts.id')
                    ->select(
                        'account_subs.name as asub',
                        'payees.name as payee_name',
                        'banks.name as bank',
                        'transactions.amount as amount',
                        'account_types.name as at',
                        'transactions.date',
                        'transactions.cheque_no'
                    )
                    ->where('transactions.bank_id', $request->bank_id)
                    ->where('transactions.account_type_id', $request->account_type_id)
                     ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });
	        if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);
                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'fourth']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }

            }

            else {
                $result_query = $query->join('payees', 'transactions.payee_id', '=', 'payees.id')
                    ->join('account_subs', 'transactions.account_sub_id', '=', 'account_subs.id')
                    ->select(
                        'account_subs.name as asub',
                        'payees.name as payee_name',
                        'transactions.amount as amount',
                        'transactions.date',
                        'transactions.cheque_no'
                    )
                    ->where('transactions.bank_id', $request->bank_id)
                    ->where('transactions.account_type_id', $request->account_type_id)
                    ->where('transactions.bank_account_id', $request->bank_account_id)
                     ->where(function ($query){
                        $query->where('transactions.status' , 'COMPLETED');
                        $query->orWhere('transactions.status' , 'ADVICE_SENT');
                    });
		if ($from != null && $to != null) {
                    $result_query->whereBetween('transactions.date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'fifth']]);
                } else {
                    return response()->json(['error' => 'No result found for the search criteria']);
                }
            }
        } catch (Exception $exception) {
            if ($exception instanceof ModelNotFoundException) {
                return response()->json(['error' => 'No result found for the search criteria']);
            }
        }

    }


 public function r_generic(Request $request)
    {

        $from = $request->from;
        $to = $request->to;
        try {
            $query = DB::table('receipts');

            if ($request->bank_id == null && $request->account_code_id == null && $request->bank_account_id == null) {
                $result_query = $query
                    ->join('receipt_codes', 'receipts.account_code_id', '=', 'receipt_codes.id')
                    ->join('banks', 'receipts.bank', '=', 'banks.id')
                    ->join('bank_accounts', 'receipts.bank_account', '=', 'bank_accounts.id')
                    ->join('branches', 'receipts.branch', '=', 'branches.id')
                    ->select(
                        'receipts.receipt_date',
                        'payee',
                        'receipt_codes.name as account_name',
                        'receipt_codes.account_code',
                        'amount',
                        'narration',
                        'receipt_number',
                        'banks.name as bank',
                        'bank_accounts.account_number',
                        'branches.name as branch'
                    );
                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.receipt_date', [$from, $to]);
                }

                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'sixth']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            } elseif ($request->account_code_id == null && $request->bank_account_id == null) {
                $result_query =
                    $query
                        ->join('banks', 'receipts.bank', '=', 'banks.id')
                        ->join('bank_accounts', 'receipts.bank_account', '=', 'bank_accounts.id')
                        ->join('branches', 'receipts.branch', '=', 'branches.id')
                        ->join('receipt_codes', 'receipts.account_code_id', '=', 'receipt_codes.id')
                        ->select(
                            'receipts.receipt_date',
                            'receipt_number',
                            'payee',
                            'receipt_codes.name as account_name',
                            'receipt_codes.account_code',
                            'amount',
                            'narration',
                            'branches.name as branch'
                    )
                    ->where('receipts.bank', $request->bank_id);
                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.receipt_date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'first']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->bank_id == null && $request->bank_account_id == null) {
//                return response()->json($request->all());
                $result_query = $query
                    ->join('banks', 'receipts.bank', '=', 'banks.id')
                    ->join('branches', 'receipts.branch', '=', 'branches.id')
                    ->join('bank_accounts', 'receipts.bank_account', '=', 'bank_accounts.id')
                    ->select(
                        'receipts.receipt_date',
                        'receipt_number',
                        'payee',
                        'amount',
                        'narration',
                        'banks.name as bank',
                        'bank_accounts.account_number'

                    )
                    ->where('receipts.account_code_id', $request->account_code_id);


                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.receipt_date', [$from, $to]);
                }

                $results = $result_query->get();
                $sum = $this->findSum($results);
//
                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'third']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->account_code_id == null) {
                $result_query = $query
                    ->join('receipt_codes', 'receipts.account_code_id', '=', 'receipt_codes.id')
                    ->select(
                        'receipts.receipt_date',
                        'receipt_number',
                        'payee',
                        'receipt_codes.name as account_name',
                        'receipt_codes.account_code',
                        'amount',
                        'narration'
                    )
                    ->where('receipts.bank', $request->bank_id)
                    ->where('receipts.bank_account', $request->bank_account_id);
                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.receipt_date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'second']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }
            }
            elseif ($request->bank_account_id == null) {
                $result_query = $query
                    ->join('receipt_codes', 'receipts.account_code_id', '=', 'receipt_codes.id')
                    ->join('banks', 'transactions.bank_id', '=', 'banks.id')
                    ->select(
                        'receipts.receipt_date',
                        'receipt_number',
                        'payee',
                        'receipt_codes.name as account_name',
                        'receipt_codes.account_code',
                        'amount',
                        'narration'
                    )
                    ->where('receipts.bank', $request->bank_id)
                    ->where('receipts.account_code_id', $request->account_code_id);
                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);
                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'fourth']]);
                } else {
                    return response()->json(['error' => 'No record found for the search criteria']);
                }

            }

            else {
                $result_query = $query
                    ->select(
                        'receipts.receipt_date',
                        'receipt_number',
                        'payee',
                        'amount',
                        'narration'
                    )
                    ->where('receipts.bank', $request->bank_id)
                    ->where('receipts.account_code_id', $request->account_code_id)
                    ->where('receipts.bank_account', $request->bank_account_id);
                if ($from != null && $to != null) {
                    $result_query->whereBetween('receipts.receipt_date', [$from, $to]);
                }
                $results = $result_query->get();
                $sum = $this->findSum($results);

                if (sizeof($results) > 0) {
                    return response()->json(['success' => ['results' => $results, 'sum' => $sum, 'type' => 'fifth']]);
                } else {
                    return response()->json(['error' => 'No result found for the search criteria']);
                }
            }
        } catch (Exception $exception) {
            if ($exception instanceof ModelNotFoundException) {
                return response()->json(['error' => 'No result found for the search criteria']);
            }
        }

    }
	

    public function findSum($results)
    {
        $sum = 0;
        foreach ($results as $result) {
            $sum += $result->amount;
        }
        return $sum;
    }


}
