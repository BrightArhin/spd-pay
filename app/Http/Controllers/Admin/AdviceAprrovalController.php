<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Jobs\ChangeTransStatus;
use App\Jobs\SendCashierMail;
use App\Jobs\SendDirectorMail;
use App\Models\Admin\Advice;
use App\Models\Admin\Branch;
use App\Services\AdviceSigner;
use App\Models\Admin\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdviceAprrovalController extends AppBaseController
{
    use Concerns\PaginatesLists;

    public function ddf_index(Request $request){
        return $this->adviceQueue($request, 'CASHIER_SIGNED', 'admin.dashboard.ddf_index');
    }

    public function cc_index(Request $request){
        return $this->adviceQueue($request, 'FINANCE_SIGNED', 'admin.dashboard.ccindex');
    }

    public function cc_pen_index(Request $request){
        return $this->adviceQueue($request, 'PENDING', 'admin.dashboard.cc_pen_index');
    }

    /** One page of advice in a status, oldest first, searched on the server. */
    private function adviceQueue(Request $request, string $status, string $view)
    {
        $term = $this->listTerm($request);
        $query = Advice::with(['bank', 'bank_account'])->where('advices.status', $status)
            ->orderBy('advices.created_at')->orderBy('advices.id');

        $this->searchWords($query, $term, function ($q, $like, $word) {
            $q->where('advices.reference', 'like', $like)
                ->orWhereRaw("DATE_FORMAT(advices.created_at, '%M, %d %Y') LIKE ?", [$like])
                ->orWhereHas('bank', function ($b) use ($like) { $b->where('name', 'like', $like); })
                ->orWhereHas('bank_account', function ($a) use ($like) { $a->where('account_number', 'like', $like); });
            $mode = strtolower($word);
            if (strpos('cheque', $mode) === 0) $q->orWhere('advices.is_online', 'NO');
            if (strpos('online', $mode) === 0) $q->orWhere('advices.is_online', 'YES');
        });
        $advices = $this->paginateList($query);

        return view($view, compact('advices', 'term'));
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
        if(!$advice){
            return response()->json(['error'=>'No advice yet']);
        }
        if(AdviceSigner::isSigned($advice, AdviceSigner::FINANCE)){
            return response()->json(['dd_signed'=>1] + AdviceSigner::rendered($advice, AdviceSigner::FINANCE));
        }
        return response()->json(['dd_signed'=>0]);
    }

    public function getDDFSign(Request $request){
        $advice = Advice::find($request->advice_id);
        return response()->json(['advice'=>$advice]);
    }

    /**
     * Notifies the Chief Cashier once Finance has signed. The page calls this after signing without
     * waiting, so a slow mail server never delays the signature. Older pages that post signature data
     * here are signed server-side; anything they send is ignored.
     */
    public function storeDDFSign(Request $request){
        $response = $this->addDDFSign($request);
        $advice = Advice::find($request->advice_id);
        if($advice && AdviceSigner::isSigned($advice, AdviceSigner::FINANCE) && Cache::add('advice-notified-dd-' . $advice->id, 1, now()->addDays(30))){
            $cashier = User::where('role_id', 3)->first();
            if($cashier){
                SendCashierMail::dispatch($cashier);
            }
        }
        return $response;
    }

    ///CASHIER SIGNATURE METHODS
    public function checkCCSign(Request $request){
        $advice = Advice::find($request->advice_id);
        if(!$advice){
            return response()->json(['error'=>'No advice yet']);
        }
        if(AdviceSigner::isSigned($advice, AdviceSigner::CHIEF_CASHIER)){
            return response()->json(['cc_signed'=>1] + AdviceSigner::rendered($advice, AdviceSigner::CHIEF_CASHIER));
        }
        return response()->json(['cc_signed'=>0]);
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
        return response()->json(['sign' => $advice ? AdviceSigner::safeSignature($advice->cc_signature) : '']);
    }

    /**
     * Notifies the Deputy Director once the Chief Cashier has signed. The page calls this after signing
     * without waiting. Older pages that post signature data here are signed server-side; anything they
     * send is ignored.
     */
    public function storeCCSign(Request $request){
        $response = $this->addCCSign($request);
        $advice = Advice::find($request->advice_id);
        if($advice && AdviceSigner::isSigned($advice, AdviceSigner::CHIEF_CASHIER) && Cache::add('advice-notified-cc-' . $advice->id, 1, now()->addDays(30))){
            $director = User::where('role_id', 4)->first();
            if($director){
                SendDirectorMail::dispatchAfterResponse($director);
            }
        }
        return $response;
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
        $advice = Advice::find($request->advice_id);
        if(!$advice){
            return response()->json(['error'=>'Advice not found'], 404);
        }
        try{
            $rendered = AdviceSigner::sign($advice, Auth::user(), AdviceSigner::FINANCE);
        }catch (\RuntimeException $exception){
            return response()->json(['error'=>$exception->getMessage()], 422);
        }

        return response()->json(['dd_signed'=>1] + $rendered);
    }

    public function addCCSign(Request $request){
        $advice = Advice::find($request->advice_id);
        if(!$advice){
            return response()->json(['error'=>'Advice not found'], 404);
        }
        $firstSigning = !AdviceSigner::isSigned($advice, AdviceSigner::CHIEF_CASHIER);
        try{
            $rendered = AdviceSigner::sign($advice, Auth::user(), AdviceSigner::CHIEF_CASHIER);
        }catch (\RuntimeException $exception){
            return response()->json(['error'=>$exception->getMessage()], 422);
        }

        if($firstSigning){
            $transactions = Transaction::where('advice_created_at',$advice->created_at)->where('status','AWAITING')->get();
            foreach($transactions as $transaction){
                $transaction->status = 'ADVICE_GENERATED';
                $transaction->save();
            }
        }

        return response()->json(['cc_signed'=>1] + $rendered);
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
