<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\Account_BalanceDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateAccount_BalanceRequest;
use App\Http\Requests\Admin\UpdateAccount_BalanceRequest;
use App\Models\Admin\Account_Balance;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\FinancialYear;
use App\Repositories\Admin\Account_BalanceRepository;
use Carbon\Carbon;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Response;

class Account_BalanceController extends AppBaseController
{
    /** @var  Account_BalanceRepository */
    private $accountBalanceRepository;

    public function __construct(Account_BalanceRepository $accountBalanceRepo)
    {
        $this->accountBalanceRepository = $accountBalanceRepo;
    }

    /**
     * Display a listing of the Account_Balance.
     *
     * @param Account_BalanceDataTable $accountBalanceDataTable
     * @return Response
     */
    public function index(Account_BalanceDataTable $accountBalanceDataTable)
    {
        return $accountBalanceDataTable->render('admin.account__balances.index');
    }

    /**
     * Show the form for creating a new Account_Balance.
     *
     * @return Response
     */
    public function create()
    {
        $banks = Bank::get()->pluck('name','id');
        return view('admin.account__balances.create',compact(['banks']));
    }

    /**
     * Store a newly created Account_Balance in storage.
     *
     * @param CreateAccount_BalanceRequest $request
     *
     * @return Response
     */
    public function store(Request $request)
    {

//        return $request->all();
        $fin_year = FinancialYear::latest()->first();
        $accountBalance = new Account_Balance();
        $accountBalance->bank_account =  $request->bank_account;
        $accountBalance->bank = $request->bank;
        $accountBalance->branch =  $request->branch;
        $accountBalance->amount = $request->amount;
        $accountBalance->trans_type = $request->trans_type;
        $accountBalance->description = $request->remark;
        $accountBalance->financial_year = $fin_year->end;



            switch ($request->trans_type){
                case 'INTEREST':
                case 'RECEIPTS':
                case 'FUNDS_TRANSFER' :
                $current_account_balance = Account_Balance::where('bank_account',$request->bank_account)->latest()->first();
                if($current_account_balance){
                    $accountBalance->prev_balance = $current_account_balance->current_balance;
                    $accountBalance->current_balance = $current_account_balance->current_balance + $request->amount;
                }else{
                    $accountBalance->prev_balance = 0.00;
                    $accountBalance->current_balance = $request->amount;
                }
                    break;
                case 'CHARGES':
                case 'TRANSFER_DEBIT':
                 //    $request->all();
                    $current_account_balance = Account_Balance::where('bank_account',$request->bank_account)->latest()->first();
                    if($current_account_balance){
                    $accountBalance->prev_balance = $current_account_balance->current_balance;
                    $accountBalance->current_balance = $current_account_balance->current_balance - $request->amount;
                }else{
                    $accountBalance->prev_balance = 0.00;
                    $accountBalance->current_balance = $request->amount;
                }
                    break;
                case 'INITIAL DEPOSIT':
                    $accountBalance->prev_balance = $request->amount;
                    $accountBalance->current_balance = $request->amount;
                    break;
//                case 'FUNDS_TRANSFER' :
//                    $call_account_balance = Account_Balance::where('bank_account',$request->s_bank_account)->latest()->first();
//                    $caller = new Account_Balance();
//                    $caller->prev_balance = $call_account_balance->current_balance;
//                    $caller->current_balance = $call_account_balance->current_balance - $request->amount;
//                    $caller->amount = $request->amount;
//                    $caller->branch = $request->s_branch;
//                    $caller->bank = $request->bank;
//                    $caller->description = 'TRANSFER TO CURRENT ACCOUNT';
//                    $caller->bank_account = $request->s_bank_account;
//                    $caller->trans_type = 'TRANSFER_DEBIT';
//
//                    $credit_account_balance = Account_Balance::where('bank_account',$request->d_bank_account)->latest()->first();
//                    if($credit_account_balance){
//                        $accountBalance->prev_balance = $credit_account_balance->current_balance;
//                        $accountBalance->current_balance = $credit_account_balance->current_balance + $request->amount;
//                    }else{
//                        $accountBalance->prev_balance = $request->amount;
//                        $accountBalance->current_balance = $request->amount;
//                    }
//
//                    $caller->save();
            }

        $accountBalance->save();

        Flash::success('Account  Balance saved successfully.');

        return redirect(route('admin.accountBalances.index'));

    }


    public function getReportForm(){
        $year = FinancialYear::latest()->first();
        $banks = Bank::get()->pluck('name', 'id');
        $f_year = ($year->end-1).'/'.$year->end;
        return view('admin.dashboard.account_summary', compact(['banks','f_year']));
    }

    public function all(Request $request)
    {

        global $balance_b_f ;
        global $balance_c_d ;
        global $searched_day_count;
        global $day;
        $report = array();
        $result = null;
        $display_array = array();
        $financial_year = FinancialYear::latest()->first();
//        return $request->date;

        if($request->date != null){
            $searched_day_count = Account_Balance::whereDate('created_at',$request->date)->count();
//            return $searched_day_count;
            if($searched_day_count < 1){
              $latest_day = Account_Balance::where('created_at' , '<' ,Carbon::parse($request->date)->isoFormat('YYYY-MM-DD'))->latest()->first();
              if($latest_day){
                  $day = Carbon::parse($latest_day->created_at)->isoFormat('YYYY-MM-DD');
              }else{
                  $day = $request->date;
              }
            }else{
                $day = $request->date;
//                return $day;
            }
        }else{

            $searched_day_count = Account_Balance::where('created_at',Carbon::now()->isoFormat('YYYY-MM-DD'))->count();

            if($searched_day_count < 1){

                $latest_day = Account_Balance::where('created_at' , '<' ,Carbon::now()->isoFormat('YYYY-MM-DD'))->latest()->first();

                if($latest_day){
                    $day = Carbon::parse($latest_day->created_at)->isoFormat('YYYY-MM-DD');
//                    return $day;
                }else{
//                    $now_latest = Account_Balance::latest()->first()->created_at;

                    $day = Carbon::parse(Carbon::now())->isoFormat('YYYY-MM-DD');
                }
            }else{
//                $now_latest = Account_Balance::latest()->first()->created_at;

                $day = Carbon::parse(Carbon::now())->isoFormat('YYYY-MM-DD');
            }
        }

//        $day = Carbon::parse($day)->isoFormat('YYYY-MM-DD');
//        return $day;


        $query = DB::table('account_balances')
            ->join('banks', 'account_balances.bank', '=', 'banks.id')
            ->join('branches', 'account_balances.branch', '=', 'branches.id')
            ->join('bank_accounts', 'account_balances.bank_account', '=', 'bank_accounts.id')
            ->select(
                'account_balances.id',
                'bank_accounts.account_number',
                'account_balances.trans_type',
                'banks.name as bank',
                'branches.name as branch',
                'account_balances.amount',
                'account_balances.financial_year',
                'account_balances.current_balance',
                'account_balances.prev_balance',
                'account_balances.created_at'
            );
//    ->having('account_balances.trans_type');

        if($request->year != null && $request->date != null){

            $result = $query
                ->where('account_balances.financial_year', $request->year)
                ->whereDate('account_balances.created_at', $day);

        }elseif($request->year != null && $request->date == null){

            $result= $query
                ->where('account_balances.financial_year', $request->year)
                ->whereDate('account_balances.created_at', $day);


        }elseif($request->date !=null && $request->year == null){

            $result = $query
                ->where('account_balances.financial_year', $financial_year->end)
                ->whereDate('account_balances.created_at', $day);


        } else{

            $result = $query
                ->whereDate('account_balances.created_at', $day)
                ->where('account_balances.financial_year', $financial_year->end);

        }


        $the_result = $result->get();
//        return $the_result;
        $count = 0;

        if (sizeof($the_result) > 0){
            $payments = 0;
            $receipts = 0;
            $final = ['bank' => '', 'branch' => '', 'account_number' => '', 'payments' => 0, 'receipts' => 0 , 'balance_bf'=>0, 'balance_cd'=>0];

            $account_number = '';

            $latest_balance = null;
            $bank = '';
            $branch = '';
            for ($i = 0; $i < sizeof($the_result); $i++) {
                for ($j = 0 ; $j < sizeof($the_result)  ; $j++) {
                    if ($the_result[$j]->account_number == $the_result[$i]->account_number) {
                        $count++;
                        $account_number = $the_result[$j]->account_number;
                        $bank = $the_result[$j]->bank;
                        $branch = $the_result[$j]->branch;

                        $account = BankAccount::where('account_number', $account_number)->first();
                        if($searched_day_count > 0){
                            $balance_bf = Account_Balance::where('bank_account', $account->id)->whereDate('created_at','<',$day)->latest('created_at')->first();
                        }else{
                            $balance_bf = Account_Balance::where('bank_account', $account->id)->whereDate('created_at','=',$day)->latest('created_at')->first();
                        }
//                        return $balance_bf;
                        if($balance_bf){
                            $balance_b_f = $balance_bf->current_balance;
                        }else{
                            $balance_b_f = 0.00;
                        }

                        if ($the_result[$j]->trans_type == 'TRANSFER_CREDIT' || $the_result[$j]->trans_type == 'FUNDS_TRANSFER' || $the_result[$j]->trans_type == 'INTEREST' || $the_result[$j]->trans_type == 'RECEIPTS') {
                            $receipts += $the_result[$j]->amount;
                        } else if ($the_result[$j]->trans_type == 'TRANSFER_DEBIT' || $the_result[$j]->trans_type == 'CHARGES' || $the_result[$j]->trans_type == 'ADVICE_PAYMENTS') {
                            $payments += $the_result[$j]->amount;
                        }

                    }
                }

                if ($account_number != '') {
//                    return $balance_b_f;
                    $final['account_number'] = $account_number;
                    $final['bank'] = $bank;
                    $final['branch'] = $branch;
                       if($searched_day_count < 1){
                          $payments = 0.00;
                          $receipts= 0.00;
                       }
//                    return $searched_day_count;
                        $balancing = $balance_b_f + $receipts - $payments;

                        $final['receipts'] = number_format($receipts,2);
                        $final['payments'] = number_format($payments,2);
                        $final['balance_bf'] = number_format($balance_b_f,2);
                        $final['balance_cd'] = number_format($balancing,2);



                    if(!$report){
                        $report[$account_number] = $final;
                    }else{
                        if(!array_key_exists($account_number, $report) ){
                            $report[$account_number] = $final;
                        }
                    }

                }
                $payments = 0;
                $receipts = 0;
                $final = ['bank' => '', 'branch' => '', 'account_number' => '', 'payments' => 0, 'receipts' => 0, 'balance_bf'=>0, 'balance_cd'=>0];

            }

//          return $report;
//
//            return $result_array;



            $all_balance_accounts = DB::table('account_balances')
                ->join('bank_accounts', 'account_balances.bank_account', '=', 'bank_accounts.id')
                ->select('bank_accounts.account_number')->distinct()
                ->get();
            $work= array();
            foreach ($all_balance_accounts as $key=>$value){
                array_push($work, $value->account_number);
            }


//           return $work;
//        return array_values($balance_accounts) ;

            $resulting = array_diff_key( array_flip( $work ), $report  );
            $other_accounts =  array_flip($resulting);
//            return $other_accounts;
            foreach ($other_accounts as $other_account){
                $in_account = BankAccount::where('account_number', $other_account)->first();
                $in_latest_balance = Account_Balance::where('bank_account',$in_account->id)->whereDate('created_at', '<',$day)
                    ->latest()
                    ->first();
                if($in_latest_balance){
                    $not_found = [
                        'bank'=>$in_account->bank->name,
                        'branch'=>$in_account->branch->name,
                        'account_number'=>$other_account,
                        'payments'=>'0.00',
                        'receipts'=>'0.00',
                        'balance_bf'=>number_format($in_latest_balance->current_balance,2),
                        'balance_cd'=>number_format($in_latest_balance->current_balance,2),
                    ];
                    $display_array[$other_account] = $not_found;
                }else{
                    $not_found = [
                        'bank'=>$in_account->bank->name,
                        'branch'=>$in_account->branch->name,
                        'account_number'=>$other_account,
                        'payments'=>'0.00',
                        'receipts'=>'0.00',
                        'balance_bf'=>'0.00',
                        'balance_cd'=>'0.00',
                    ];
                    $display_array[$other_account] = $not_found;
                }


            }

            $report += $display_array;

            return response()->json(['success'=>$report]) ;
        }else{
            return response()->json(['error'=>'No records found for the search criteria']);
        }
    }
    public function generic(){

    }

    /**
     * Display the specified Account_Balance.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $accountBalance = $this->accountBalanceRepository->find($id);

        if (empty($accountBalance)) {
            Flash::error('Account  Balance not found');

            return redirect(route('admin.accountBalances.index'));
        }

        return view('admin.account__balances.show')->with('accountBalance', $accountBalance);
    }

    /**
     * Show the form for editing the specified Account_Balance.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {

        $accountBalance = Account_Balance::find($id);

        if (empty($accountBalance)) {
            Flash::error('Account  Balance not found');

            return redirect(route('admin.accountBalances.index'));
        }

        return view('admin.account__balances.edit')->with('accountBalance', $accountBalance);
    }

    /**
     * Update the specified Account_Balance in storage.
     *
     * @param  int              $id
     * @param UpdateAccount_BalanceRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAccount_BalanceRequest $request)
    {
        $accountBalance = $this->accountBalanceRepository->find($id);

        if (empty($accountBalance)) {
            Flash::error('Account  Balance not found');

            return redirect(route('admin.accountBalances.index'));
        }

        $accountBalance = $this->accountBalanceRepository->update($request->all(), $id);

        Flash::success('Account  Balance updated successfully.');

        return redirect(route('admin.accountBalances.index'));
    }

    /**
     * Remove the specified Account_Balance from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $accountBalance = $this->accountBalanceRepository->find($id);

        if (empty($accountBalance)) {
            Flash::error('Account  Balance not found');

            return redirect(route('admin.accountBalances.index'));
        }

        $this->accountBalanceRepository->delete($id);

        Flash::success('Account  Balance deleted successfully.');

        return redirect(route('admin.accountBalances.index'));
    }
}
