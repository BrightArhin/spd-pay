<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ReceiptDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateReceiptRequest;
use App\Http\Requests\Admin\UpdateReceiptRequest;
use App\Models\Admin\Account_Balance;
use App\Models\Admin\AccountType;
use App\Models\Admin\Bank;
use App\Models\Admin\Branch;
use App\Models\Admin\FinancialYear;
use App\Models\Admin\Payee;
use App\Models\Admin\Receipt;
use App\Models\Admin\ReceiptCodes;
use App\Models\Admin\ReceiptIncrement;
use App\Repositories\Admin\ReceiptRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Response;
use Illuminate\Support\Facades\DB;




class ReceiptController extends AppBaseController
{
    /** @var  ReceiptRepository */
    private $receiptRepository;

    public function __construct(ReceiptRepository $receiptRepo)
    {
        $this->receiptRepository = $receiptRepo;
    }

    /**
     * Display a listing of the Receipt.
     *
     * @param ReceiptDataTable $receiptDataTable
     * @return Response
     */
    public function index(ReceiptDataTable $receiptDataTable)
    {
        return $receiptDataTable->render('admin.receipts.index');
    }

    /**
     * Show the form for creating a new Receipt.
     *
     * @return Response
     */
    public function create()
    {
        global $last_increment;
        $increment = ReceiptIncrement::latest()->first();
        if($increment){
            $last_increment = $increment->last_increment;
        }else{
            $last_increment = 0;
        }
//        return $last_increment;
        $banks = Bank::get()->pluck('name','id');
        return view('admin.receipts.create',compact(['banks', 'last_increment']));
    }

    /**
     * Store a newly created Receipt in storage.
     *
     * @param CreateReceiptRequest $request
     *
     * @return Response
     */
    public function store(CreateReceiptRequest $request)
    {
        $input = $request->all();

        $fin_year = FinancialYear::latest()->first();
        $accountBalance = new Account_Balance();
        $accountBalance->bank_account =  $request->bank_account;
        $accountBalance->bank = $request->bank;
        $accountBalance->branch =  $request->branch;
        $accountBalance->amount = $request->amount;
        $accountBalance->trans_type = 'RECEIPTS';
        $accountBalance->description = $request->remark;
        $accountBalance->financial_year = $fin_year->end;

        $current_account_balance = Account_Balance::where('bank_account',$request->bank_account)->latest()->first();
        if($current_account_balance){
            $accountBalance->prev_balance = $current_account_balance->current_balance;
            $accountBalance->current_balance = $current_account_balance->current_balance + $request->amount;
        }else{
            $accountBalance->prev_balance = 0.00;
            $accountBalance->current_balance = $request->amount;
        }
        $accountBalance->save();
        global $last_increment;
        $increment = ReceiptIncrement::latest()->first();
        if($increment){
            $last_increment = $increment->last_increment;

        }else{
            $last_increment = 0;
        }

        $receipt = new Receipt();
        $receipt->account_code_id = $request->account_code_id;
        $receipt->payment_mode = $request->payment_mode;
        $receipt->bank = $request->bank;
        $receipt->branch = $request->branch;
        $receipt->bank_account = $request->bank_account;
        $receipt->receipt_number = $request->receipt_number;
        $receipt->account_balance_id = $accountBalance->id;
        $receipt->payee = $request->payee;
        $receipt->last_increment = $last_increment + 1;
        $receipt->amount = $request->amount;
        $receipt->narration = $request->remark;
        $receipt->receipt_date  = $request->receipt_date;
        $receipt->amount_in_words = $request->amount_in_words;
        if($request->cheque_no){
            $receipt->cheque_no = $request->cheque_no;
        }

        $receipt->save();
        $increment->last_increment +=1;
        $increment->save();
        return response()->json(['success'=>$input]);

        Flash::success('Receipt saved successfully.');

        return redirect(route('admin.receipts.index'));
    }

    /**
     * Display the specified Receipt.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $receipt = $this->receiptRepository->find($id);

        if (empty($receipt)) {
            Flash::error('Receipt not found');

            return redirect(route('admin.receipts.index'));
        }

        return view('admin.receipts.show')->with('receipt', $receipt);
    }

    /**
     * Show the form for editing the specified Receipt.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $receipt = $this->receiptRepository->find($id);
        $last_increment = $receipt->last_increment;
        $banks = Bank::get()->pluck('name','id');

        if ($receipt->branch) {
//            return 'Nothing wrong';
            $the_branch = Branch::findOrFail($receipt->branch);
            $the_accounts = $the_branch->accounts()->get()->pluck('account_number', 'id');
            $edit_banks = Bank::findOrFail($receipt->bank);
            $branches = $edit_banks->branches()->get()->pluck('name', 'id');

        }

        if (empty($receipt)) {
            Flash::error('Receipt not found');

            return redirect(route('admin.receipts.index'));
        }

        return view('admin.receipts.edit',compact(['receipt','last_increment','banks','the_accounts','branches']));
    }

    /**
     * Update the specified Receipt in storage.
     *
     * @param  int              $id
     * @param UpdateReceiptRequest $request
     *
     * @return Response
     */
    public function update($id, Request $request)
    {

        $receipt = $this->receiptRepository->find($id);

        $account_code = ReceiptCodes::where('name',$request->account_code_id)->first();


        if (empty($receipt)) {
            Flash::error('Receipt not found');

            return redirect(route('admin.receipts.index'));
        }

        $receipt = $this->receiptRepository->update($request->except(['account_code_id','narration']), $id);
        $receipt->account_code_id = $account_code->id;
        $receipt->narration = $request->narration;
        $receipt->save();

        Flash::success('Receipt updated successfully.');

        return redirect(route('admin.receipts.index'));
    }

    /**
     * Remove the specified Receipt from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $receipt = $this->receiptRepository->find($id);

        if (empty($receipt)) {
            Flash::error('Receipt not found');

            return redirect(route('admin.receipts.index'));
        }

        $this->receiptRepository->delete($id);

        Flash::success('Receipt deleted successfully.');

        return redirect(route('admin.receipts.index'));
    }

    public function findCode(Request $request)
    {
        if ($request->searchTerm == "") {
            return response()->json(['error' => 'Please Enter a code name']);
        }

        $code = ReceiptCodes::query()->whereLike([
            'name'
        ], $request->searchTerm)->get();
        if (sizeof($code) >= 1) {
            return response()->json(['code' => $code]);
        } else {
            return response()->json(['error' => 'No record found for the search string']);
        }

    }

     public function reprint_receipt(Request $request){
        $receipt = Receipt::findOrFail($request->id);
        return response()->json(['success'=>$receipt]);
    }

     public function getReceipts(){
        $esTransactions = DB::table('receipts')->where('isEstate', 1)->select('amount','narration','payee')->get();
        return response()->json(['success'=>$esTransactions]);
    }
}
