<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Jobs\ChangeTransStatus;
use App\Jobs\SendCashierMail;
use App\Jobs\SendDirectorMail;
use App\Models\Admin\Advice;
use App\Models\Admin\Branch;
use App\Models\Admin\Signatures;
use App\Models\Admin\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdviceAprrovalController extends AppBaseController
{
    //

    public function ddf_index(){
       $advices = Advice::where('status', 'CASHIER_SIGNED')->get();
       return view('admin.dashboard.ddf_index', compact('advices'));
    }

    public function cc_index(){
        $advices = Advice::where('status', 'FINANCE_SIGNED')->get();
        return view('admin.dashboard.ccindex', compact('advices'));
    }

    public function cc_pen_index(){
        $advices = Advice::where('status','PENDING')->get();
        return view('admin.dashboard.cc_pen_index', compact('advices'));
    }

    public function genDDFAdvice($id){
        $advice = Advice::find($id);
        $branch = Branch::find($advice->branch_id);
        $branch_name = $branch->name;
        $advice_id = $advice->id;

        try {
            $advice_records = DB::table('transactions')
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
                ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
                ->where('bank_account_id', $advice->bank_account_id)
	       ->where('transactions.ad_ref',$advice->reference)
                ->where('advice_created_at',$advice->created_at)
		->orderBy('transactions.cheque_no','asc')
                ->get();

            if(sizeof($advice_records) >0){
                return view('admin.dashboard.ddf_approval', compact(['advice_records', 'branch_name', 'advice_id', 'advice']));
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }

    public function checkDDFSign(Request $request){
        $advice = Advice::find($request->advice_id);
        if($advice){
            if($advice->director_sign_id == 1){

                return response()->json(['dd_signed'=>1,'signature'=>$advice->dd_signature, 'name'=>$advice->dd_name, 'role'=>$advice->dd_role]);
            }else{
                return response()->json(['dd_signed'=>0]);
            }
        }else{
            return response()->json(['error'=>'No advice yet']);
        }
    }

    public function getDDFSign(Request $request){
        $advice = Advice::find($request->advice_id);
        return response()->json(['advice'=>$advice]);
    }

    public function storeDDFSign(Request $request){
        $advice = Advice::find($request->advice_id);
        $advice->dd_signature = $request->signature;
        $advice->dd_name  = $request->name;
        $advice->dd_role  = $request->role;
        $advice->status = 'FINANCE_SIGNED';
        $advice->save();
        $user = User::where('role_id', 3)->first();
        SendCashierMail::dispatch($user);
        return response()->json(['success'=>'Advice updated successfully']);
    }


    ///CASHIER SIGNATURE METHODS
    public function checkCCSign(Request $request){
        try{
            $advice = Advice::find($request->advice_id);

            if($advice){
                if($advice->cashier_sign_id == 2){

                    return response()->json(['cc_signed'=>1,'signature'=>$advice->cc_signature, 'name'=>$advice->cc_name,'role'=>$advice->cc_role]);
                }else{
                    return response()->json(['cc_signed'=>0]);
                }
            }else{
                return response()->json(['error'=>'No advice yet']);
            }
        }catch (\Exception $exception){
            return response()->json(["error"=>$exception->getMessage()]);
        }


    }

    public function getCCSign(Request $request){
        $advice = Advice::find($request->advice_id);
        return response()->json(['advice'=>$advice]);
    }

    public function getSMSAdvice(Request $request){
        $advice = Advice::find($request->advice_id);


        try {
            $advice_records = DB::table('transactions')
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
                    'transactions.narration',
                    'transactions.transcode as transcode',
                    'bank_accounts.account_number'
                )
                ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
                ->where('bank_account_id', $advice->bank_account_id)
                ->where('advice_created_at',$advice->created_at)
	       ->where('transactions.ad_ref',$advice->reference)
                ->get();

            if(sizeof($advice_records) >0){
                return response()->json(['success'=>$advice_records]);
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }



    public function getCashierSign(Request $request){
        $advice = Advice::find($request->advice_id);
        return response()->json(['sign'=>$advice->cc_signature]);
    }

    public function storeCCSign(Request $request){
        $advice = Advice::find($request->advice_id);
        $advice->cc_signature = $request->signature;
        $advice->cc_name  = $request->name;
        $advice->cc_role  = $request->role;
        $advice->status = 'CASHIER_SIGNED';
        $advice->save();
        $user = User::where('role_id',4)->first();
        $transactions = Transaction::where('advice_created_at',$advice->created_at)->where('status','AWAITING')->get();
        SendDirectorMail::dispatchAfterResponse($user);
        foreach($transactions as $transaction){
	       $transaction->status = 'ADVICE_GENERATED';
         $transaction->save();
        }
        return response()->json(['success'=>'Advice updated successfully']);
    }

    public function genPenCCAdviceForApproval($id){
        $advice = Advice::find($id);
        $branch = Branch::find($advice->branch_id);
        $branch_name = $branch->name;
        $advice_id = $advice->id;
	//return $advice;
        try {
            $advice_records = DB::table('transactions')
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
                ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
                ->where('bank_account_id', $advice->bank_account_id)
                ->where('status', 'AWAITING')
                ->where('advice_created_at',$advice->created_at)
	       ->where('transactions.ad_ref',$advice->reference)
		 ->orderBy('transactions.cheque_no','asc')
                ->get();

            if(sizeof($advice_records) >0){
                return view('admin.dashboard.cc_pen_approval', compact(['advice_records', 'branch_name', 'advice_id', 'advice']));
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }

    public function genCCAdvice($id){
        $advice = Advice::find($id);
        $branch = Branch::find($advice->branch_id);
        $branch_name = $branch->name;
        $advice_id = $advice->id;

        try {
            $advice_records = DB::table('transactions')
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
                ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
                ->where('bank_account_id', $advice->bank_account_id)

                ->where('advice_created_at',$advice->created_at)
		->where('transactions.ad_ref',$advice->reference)
		 ->orderBy('transactions.cheque_no','asc')
                ->get();

            if(sizeof($advice_records) >0){
                return view('admin.dashboard.cc_approval', compact(['advice_records', 'branch_name', 'advice_id', 'advice']));
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }

    public function addDDFSign(Request $request){
        try{
            $advice = Advice::find($request->advice_id);
            $advice->director_sign_id = 1;
            $advice->status = 'FINANCE_SIGNED';
            $advice->save();
            $signature = Signatures::find($advice->director_sign_id);
            return response()->json(['director_signature'=>$signature->file_path]);
        }catch (\Exception $exception){
            return response()->json(['error'=>$exception->getMessage()]);
        }

    }

    public function addCCSign(Request $request){
        try{
            $advice = Advice::find($request->advice_id);
            $advice->cashier_sign_id = 2;
            $advice->status = 'CASHIER_SIGNED';
            $advice->save();
            $signature = Signatures::find($advice->cashier_sign_id);
            return response()->json(['cashier_signature'=>$signature->file_path]);
        }catch (\Exception $exception){
            return response()->json(['error'=>$exception->getMessage()]);
        }

    }



    public function theAdvice($id, $view){
        $advice = Advice::find($id);
        $branch = Branch::find($advice->branch_id);
        $branch_name = $branch->name;
        $advice_id = $advice->id;

        try {
            $advice_records = DB::table('transactions')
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
                ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
                ->where('bank_account_id', $advice->bank_account_id)
                ->get();

            if(sizeof($advice_records) >0){
                return view($view, compact(['advice_records', 'branch_name', 'advice_id']));
            }

        } catch (\Exception $exception) {
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }
}
