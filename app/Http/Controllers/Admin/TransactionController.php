<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\TransactionDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateTransactionRequest;
use App\Http\Requests\Admin\UpdateTransactionRequest;
use App\Jobs\SendAdviceGeneratedMail;
use App\Jobs\SendCashierInitMail;
use App\Jobs\SendFrontDeskEdit;
use App\Jobs\SendFrontDeskEmail;
use App\Jobs\SendPayeeAlert;
use App\Models\Admin\AccountSub;
use App\Models\Admin\AccountType;
use App\Models\Admin\Advice;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Branch;
use App\Models\Admin\FinancialYear;
use App\Models\Admin\Payee;
use App\Models\Admin\PV_Numbers;
use App\Models\Admin\References;
use App\Models\Admin\Signatures;
use App\Models\Admin\Transaction;
use App\Models\User;
use App\Repositories\Admin\TransactionRepository;
use Carbon\Carbon;
use Exception;
use App\Models\Admin\ChequeRecieval;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Response;
use function PHPUnit\Framework\isEmpty;
use Illuminate\Support\Facades\DB;



class TransactionController extends AppBaseController
{
    use Concerns\PaginatesLists;

    /** Statuses in which a transaction can still be edited or deleted (before bank advice). */
    public const EDITABLE_STATUSES = ['PENDING', 'BANK_DETAILS_ADDED', 'READY_FOR_ADVICE'];

    /** @var  TransactionRepository */
    private $transactionRepository;

    public function __construct(TransactionRepository $transactionRepo)
    {
        $this->transactionRepository = $transactionRepo;
    }

    /**
     * Display a listing of the Transaction.
     *
     * @param TransactionDataTable $transactionDataTable
     * @return Response
     */
    public function index(TransactionDataTable $transactionDataTable)
    {
        return $transactionDataTable->render('admin.transactions.index', [
            'filterOptions' => \App\Support\TransactionFilters::options(),
        ]);
    }

    /**
     * Show the form for creating a new Transaction.
     *
     * @return Response
     */
    public function create()
    {
        $banks = Bank::get()->pluck('name', 'id');
        $account_types = AccountType::get()->pluck('name', 'id');
        return view('admin.transactions.create', compact(['banks', 'account_types']));
    }

    /**
     * Store a newly created Transaction in storage.
     *
     * @param CreateTransactionRequest $request
     *
     * @return Response
     */
    public function store(CreateTransactionRequest $request)
    {

        $input = $request->all();

        $transaction = $this->transactionRepository->create($input);

        Flash::success('Transaction saved successfully.');

        return redirect(route('admin.transactions.index'));
    }

    /**
     * Display the specified Transaction.
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        global $file_parts;
        $transaction = $this->transactionRepository->find($id);
        $cheque_recieval = ChequeRecieval::where('transcode', $transaction->transcode)->first();
        if ($transaction->file_path !== null) {
            $file_parts = explode('.', $transaction->file_path);
        }

        if (empty($transaction)) {
            Flash::error('Transaction not found');

            return redirect(route('admin.transactions.index'));
        }

        return view('admin.transactions.show', compact(['file_parts', 'transaction', 'cheque_recieval']));
    }

    /**
     * Show the form for editing the specified Transaction.
     *
     * @param int $id
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        global $the_accounts;
        $transaction = $this->transactionRepository->find($id);
        if (empty($transaction)) {
            Flash::error('Transaction not found');

            return redirect(route('admin.transactions.index'));
        }
        if (!in_array($transaction->status, self::EDITABLE_STATUSES, true)) {
            Flash::error('This transaction is already on bank advice and can no longer be edited.');

            return redirect(route('admin.transactions.show', $transaction->id));
        }
        if ($transaction->branch_id) {
            $the_branch = Branch::findOrFail($transaction->branch_id);
            $the_accounts = $the_branch->accounts()->get()->pluck('account_number', 'id');
            $edit_banks = Bank::findOrFail($transaction->bank_id);
            $branches = $edit_banks->branches()->get()->pluck('name', 'id');

            $account_types = AccountType::get()->pluck('name', 'id');
            $account_subs = AccountSub::get()->pluck('name', 'id');
            $banks = Bank::get()->pluck('name', 'id');

            if (empty($transaction)) {
                Flash::error('Transaction not found');

                return redirect(route('admin.transactions.index'));
            }

            return view('admin.transactions.edit',
                compact(['transaction', 'banks',  'the_accounts', 'account_types', 'account_subs','branches'])
            );
        }


        $account_types = AccountType::get()->pluck('name', 'id');
        $account_subs = AccountSub::get()->pluck('name', 'id');
        $banks = Bank::get()->pluck('name', 'id');

        if (empty($transaction)) {
            Flash::error('Transaction not found');

            return redirect(route('admin.transactions.index'));
        }

        return view('admin.transactions.edit',
            compact(['transaction', 'banks',  'the_accounts', 'account_types', 'account_subs'])
        );
    }

    /**
     * Update the specified Transaction in storage.
     *
     * @param int $id
     * @param UpdateTransactionRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateTransactionRequest $request)
    {
        try {
            $transaction = $this->transactionRepository->find($id);

            if (empty($transaction)) {
                Flash::error('Transaction not found');

                return redirect(route('admin.transactions.index'));
            }

            // Once advice is generated the amount and payee are on a signed letter; they can't change here.
            if (!in_array($transaction->status, self::EDITABLE_STATUSES, true)) {
                return response()->json(['error' => 'This transaction is already on bank advice and can no longer be edited.'], 409);
            }

            $data = $request->only(['payee_id', 'amount', 'narration', 'v_date', 'account_type_id', 'account_sub_id']);
            $data['isEstate'] = in_array($request->isEstate, ['on', '1', 1, true, 'true'], true) ? 1 : 0;
            $transaction = $this->transactionRepository->update($data, $id);

            Flash::success('Transaction updated successfully.');
            return response()->json(['success' => 'Transaction updated successfully']);
        } catch (\Exception $exception) {
            return response()->json(['error' => $exception->getMessage()]);
        }

//        return response()->json(['success'=>'Transaction updated successfully']);

//        return redirect(route('admin.transactions.index'));
    }

    /**
     * Remove the specified Transaction from storage.
     *
     * @param int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $transaction = $this->transactionRepository->find($id);

        if (empty($transaction)) {
            Flash::error('Transaction not found');

            return redirect(route('admin.transactions.index'));
        }

        abort_unless(optional(Auth::user()->role)->name === \App\Support\Navigation::ADMIN, 403);
        if (!in_array($transaction->status, self::EDITABLE_STATUSES, true) && $transaction->status !== 'CANCELLED') {
            Flash::error('Transactions already on bank advice can\'t be deleted; cancel the advice first.');

            return redirect(route('admin.transactions.index'));
        }

        $this->transactionRepository->delete($id);

        Flash::success('Transaction deleted successfully.');

        return redirect(route('admin.transactions.index'));
    }

    /**
     * Payee lookup for the transaction forms: every typed word must appear in the name
     * (any order), or the digits match a phone number.
     */
    public function findPayee(Request $request)
    {
        $term = is_string($request->searchTerm) ? trim(preg_replace('/\s+/u', ' ', $request->searchTerm)) : '';
        if ($term === '') {
            return response()->json(['error' => 'Please Enter a name']);
        }

        $digits = preg_replace('/\D+/', '', $term);
        $isPhone = strlen($digits) >= 4 && !preg_match('/\p{L}/u', $term);
        $payees = Payee::query()
            ->where(function ($q) use ($term, $digits, $isPhone) {
                if ($isPhone) {
                    $needle = ltrim($digits, '0');
                    if (strlen($needle) === 12 && strpos($needle, '233') === 0) {
                        $needle = substr($needle, 3);
                    }
                    foreach (['phone_number', 'phone_number_2', 'phone_number_3'] as $column) {
                        $q->orWhereRaw("CAST($column AS CHAR) LIKE ?", ['%' . $needle . '%']);
                    }
                } else {
                    foreach (explode(' ', $term) as $word) {
                        $q->where('name', 'like', '%' . addcslashes($word, '\\%_') . '%');
                    }
                }
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'type', 'phone_number', 'phone_number_2', 'phone_number_3']);

        if ($payees->isEmpty()) {
            return response()->json(['error' => 'No record found for the search string']);
        }

        return response()->json(['payee' => $payees->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'phone' => \App\Support\PayeeMatcher::formatPhone(\App\Support\PayeeMatcher::normalisePhone($p->phone_number)),
            ];
        })]);
    }

    public function cancel(Request $request){
        $transaction = Transaction::findOrFail($request->id);
        // Once a payment is on a bank advice the bank has been (or will be) told about it.
        if (!in_array($transaction->status, self::EDITABLE_STATUSES, true)) {
            return response()->json(['error' => 'This payment is already on a bank advice and can no longer be cancelled.'], 422);
        }
        $transaction->status = 'CANCELLED';
        $transaction->save();
        return response()->json(['success'=>'Transaction cancelled successfully']);
    }

    public function findRef(Request $request)
    {
        if ($request->searchTerm == "") {
            return response()->json(['error' => 'Please Enter a RefCode']);
        }
        $trans = Transaction::query()->whereLikeC([
            'transcode'
        ], $request->searchTerm)->first();
        if ($trans == null) {
            return response()->json(['error' => "No record found for the search string"]);
        }
        if ($trans->status == 'PENDING') {
            return response()->json(['error' => "Cheque is not ready"]);
        } else if ($trans->status == 'COMPLETED') {
            return response()->json(['error' => "Cheque  already  collected"]);
        } else {
            return response()->json(['trans' => $trans]);

        }
    }

    public function uniqidReal($length = 6)
    {

        if (function_exists("random_bytes")) {
            $bytes = random_bytes(ceil($length / 2));
        } elseif (function_exists("openssl_random_pseudo_bytes")) {
            $bytes = openssl_random_pseudo_bytes(ceil($length / 2));
        } else {
            throw new Exception("no cryptographically secure random function available");
        }
        return substr(bin2hex($bytes), 0, $length);
    }

    public function storeTransaction(CreateTransactionRequest $request)
    {
        $input = $request->all();



        try {

            $transaction = $this->transactionRepository->create([
                'payee_id' => $input['payee_id'],
                'amount' => $input['amount'],
                'v_date' => $input['v_date'],
                'account_type_id' => $input['account_type_id'],
                'account_sub_id' => $input['account_sub_id'],
                'narration' => $input['narration'],
                'user_id' => Auth::id(),

            ]);


             $payee = Payee::find($input['payee_id']);
             SendPayeeAlert::dispatch($payee);
            return response()->json(['success' => 'Transaction created successfully']);
        } catch (\Exception $e) {
            if ($e instanceof QueryException) {
                $errorCode = $e->errorInfo[1];
                if ($errorCode === 1062) {
                    return response()->json(['error' => 'Cheque number already exist. Verify and try again!!']);
                }
            }
            return response()->json(['error' => $e->getMessage()]);
        }

    }

    public function okForCheques(Request $request)
    {
        $ids = collect($request->input('advicePayees', []))->pluck('id')->filter()->map(function ($id) { return (int) $id; })->unique()->values();
        $isOnline = $request->is_online === 'YES' ? 'YES' : 'NO';
        if ($ids->isEmpty() || !$request->filled('bank_account_id') || !$request->filled('ad_ref')) {
            return response()->json(['error' => 'Generate the advice again, then submit it.']);
        }
        $reference = References::find($request->ref_id);
        if (!$reference) {
            return response()->json(['error' => 'That reference format is not set up for this branch.']);
        }

        try {
            $result = DB::transaction(function () use ($request, $ids, $isOnline, $reference) {
                // Only cheques still waiting, on this account and payment mode, go on the advice.
                $transactions = Transaction::whereIn('id', $ids)
                    ->where('status', 'READY_FOR_ADVICE')
                    ->where('bank_account_id', (int) $request->bank_account_id)
                    ->where('is_online', $isOnline)
                    ->lockForUpdate()
                    ->get();
                if ($transactions->isEmpty()) {
                    return null;
                }

                session()->forget('advice_id');
                $advice = Advice::create([
                    'advice_date' => Carbon::now(),
                    'bank_id' => $request->bank_id,
                    'bank_account_id' => $request->bank_account_id,
                    'branch_id' => $request->branch_id,
                    'from_date' => $request->from,
                    'to_date' => $request->to,
                    'reference' => $request->ad_ref,
                    'is_online' => $isOnline,
                    'status' => $isOnline === 'NO' ? 'PENDING' : 'FINANCE_SIGNED',
                ]);
                foreach ($transactions as $transaction) {
                    $transaction->status = $isOnline === 'NO' ? 'AWAITING' : 'ADVICE_GENERATED';
                    $transaction->advice_created_at = $advice->created_at;
                    $transaction->ad_ref = $request->ad_ref;
                    $transaction->save();
                }
                References::where('id', $reference->id)->lockForUpdate()->first()->increment('increment');

                return ['count' => $transactions->count(), 'skipped' => $ids->count() - $transactions->count()];
            });
        } catch (Exception $exception) {
            return response()->json(['error' => 'The advice could not be saved. Please try again.']);
        }

        if (!$result) {
            return response()->json(['error' => 'These cheques are no longer waiting for advice. Someone may have already put them on an advice. Generate the advice again.']);
        }

        return response()->json(['success' => 'Advice Saved For Approval', 'count' => $result['count'], 'skipped' => $result['skipped']]);
    }


    public function pendingTransaction(Request $request)
    {
        $banks = Bank::get()->pluck('name','id');
        [$transactions, $term] = $this->transactionQueue($request, 'PENDING');
        return view('admin.dashboard.pend_trans', compact(['transactions', 'banks', 'term']));
    }

    /** One page of a work queue, oldest first, searched on the server. */
    private function transactionQueue(Request $request, string $status): array
    {
        $term = $this->listTerm($request);
        $query = Transaction::with('payee')->where('transactions.status', $status)
            ->orderBy('transactions.created_at')->orderBy('transactions.id');

        $this->searchWords($query, $term, function ($q, $like, $word) {
            $q->whereHas('payee', function ($p) use ($like) { $p->where('name', 'like', $like); })
                ->orWhere('transactions.narration', 'like', $like)
                ->orWhere('transactions.transcode', 'like', $like)
                ->orWhereRaw("DATE_FORMAT(transactions.created_at, '%M, %d %Y') LIKE ?", [$like]);
            $amount = str_replace(',', '', $word);
            if (is_numeric($amount)) {
                $q->orWhereRaw('CAST(transactions.amount AS CHAR) LIKE ?', ['%' . $amount . '%']);
            }
        });

        return [$this->paginateList($query), $term];
    }

    public function getTransactionDetails(Request $request)
    {
        $banks = Bank::get()->pluck('name', 'id');
        $transaction = Transaction::findOrFail($request->id);
        return view('admin.dashboard.cashier_info', compact(['transaction', 'banks']));
    }

    public function complete_transDetails(Request $request)
    {
        $transaction = Transaction::findOrFail($request->id);
        $branch = Branch::findOrFail($transaction->branch_id);
        $pvs = $branch->pvs()->get()->pluck('code', 'id');

        return view('admin.dashboard.f_complete', compact(['transaction', 'pvs']));
    }

    public function save_f_complete(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'cheque_no' => 'required|string|max:50',
            'date' => 'required|date_format:Y-m-d',
            'pv_id' => 'required|integer',
            'transaction_pv' => 'required|string',
            'bank_account_id' => 'required|integer',
        ], [
            'cheque_no.required' => 'Enter the cheque number (or transfer reference).',
            'date.required' => 'Choose the cheque date.',
            'date.date_format' => 'Choose the cheque date from the calendar.',
            'pv_id.required' => 'Generate the PV number before saving.',
            'transaction_pv.required' => 'Generate the PV number before saving.',
        ]);

        // The same cheque (or transfer reference) can't be issued twice from one account.
        $current = Transaction::find($request->id);
        if ($current) {
            $taken = Transaction::with('payee')
                ->where('bank_account_id', $current->bank_account_id)
                ->where('cheque_no', trim($request->cheque_no))
                ->where('id', '!=', $current->id)
                ->where('status', '!=', 'CANCELLED')
                ->first();
            if ($taken) {
                return Redirect::back()->withInput()->withErrors(['cheque_no' => trim($request->cheque_no) . ' is already used on this account, for '
                    . (optional($taken->payee)->name ?: 'another payment') . ' (GH¢ ' . number_format($taken->amount, 2) . '). Check the number and try again.']);
            }
        }

        try {
            $transaction = Transaction::findOrfail($request->id);
            $transaction->cheque_no =  $request->cheque_no;
            $transaction->date = $request->date;
            $transaction->transcode = $request->transaction_pv;
            $transaction->status = 'READY_FOR_ADVICE';
            $transaction->save();
            $bank_account = BankAccount::findOrFail($request->bank_account_id);
            $bank_account->prev_cheque_no = $bank_account->current_cheque_no;
            $bank_account->current_cheque_no = $request->cheque_no;
            $bank_account->save();
            $pv = PV_Numbers::findOrFail($request->pv_id);
            $pv->increment += 1;
            $pv->save();
            \Laracasts\Flash\Flash::success(($transaction->is_online === 'YES' ? 'Payment ' : 'Cheque ') . $transaction->cheque_no . ' saved for ' . optional($transaction->payee)->name . '. It is now ready for bank advice.');
            return redirect(route('admin.transactions.complete'));
        } catch (Exception $e) {
            if ($e instanceof QueryException) {
                $errorCode = $e->errorInfo[1];
                if ($errorCode === 1062) {
	//	$pv = PV_Numbers::findOrFail($request->pv_id);
          //  	$pv->increment += 1;
            //    $pv->save();
                    return Redirect::back()->withInput()->withErrors(['cheque_no' => 'That cheque number has already been used. Check the cheque and try again.']);
                }
            }
        }

    }

    public function save_cashier_info(Request $request)
    {
//          return $request->all();
//        $transactions = Transaction::where('status','PENDING')->get();
        $transaction = Transaction::findOrfail($request->id);
        $transaction->bank_id = $request->bank_id;
        $transaction->bank_account_id = $request->bank_account_id;
        $transaction->branch_id = $request->branch_id;
        $transaction->status = 'BANK_DETAILS_ADDED';
        $transaction->is_online = $request->is_online == 'on' ? "YES" : "NO";
        $transaction->save();
     //   $users = User::where('role_id', 5)->get();
        \Laracasts\Flash\Flash::success('Transaction updated successfully.');
       // SendFrontDeskEmail::dispatch($users);
        return redirect(route('admin.transactions.pending'));

    }

    /**
     * Chief Cashier changes a transaction's bank details (or sends it back to pending).
     * A cheque already written against the old account is voided: the account's cheque
     * counter and the PV counter roll back only if this was the last number issued.
     */
    public function cc_edit_transaction(Request $request)
    {
        $transaction = Transaction::find($request->id);
        if (!$transaction) {
            return response()->json(['error' => 'Transaction not found.'], 404);
        }
        if (!in_array($transaction->status, self::EDITABLE_STATUSES, true)) {
            return response()->json(['error' => 'This transaction is already on bank advice and can no longer be edited.'], 409);
        }

        $hasBank = $request->filled('bank_id') || $request->filled('branch_id') || $request->filled('bank_account_id');
        if ($hasBank) {
            $request->validate([
                'bank_id' => 'required|integer|exists:banks,id',
                'branch_id' => 'required|integer|exists:branches,id',
                'bank_account_id' => 'required|integer|exists:bank_accounts,id',
            ]);
            $account = BankAccount::find($request->bank_account_id);
            if ((int) $account->bank_id !== (int) $request->bank_id || (int) $account->branch_id !== (int) $request->branch_id) {
                return response()->json(['error' => 'That account does not belong to the selected bank and branch.'], 422);
            }
        }

        DB::transaction(function () use ($transaction, $request, $hasBank) {
            $this->voidIssuedCheque($transaction);

            if ($hasBank) {
                $transaction->bank_id = $request->bank_id;
                $transaction->branch_id = $request->branch_id;
                $transaction->bank_account_id = $request->bank_account_id;
                $transaction->is_online = $request->is_online == 'on' ? 'YES' : 'NO';
                $transaction->status = 'BANK_DETAILS_ADDED';
            } else {
                $transaction->status = 'PENDING';
            }
            $transaction->save();
        });

        return response()->json(['success' => 'Transaction Updated Successfully']);
    }

    /** Undoes the cheque and PV number the front desk issued, when they are still the latest. */
    private function voidIssuedCheque(Transaction $transaction): void
    {
        if ($transaction->cheque_no && $transaction->bank_account_id) {
            $account = BankAccount::lockForUpdate()->find($transaction->bank_account_id);
            if ($account && (string) $account->current_cheque_no === (string) $transaction->cheque_no) {
                $account->current_cheque_no = $account->prev_cheque_no;
                $account->prev_cheque_no = null;
                $account->save();
            }
        }
        if ($transaction->pv_id && $transaction->transcode) {
            $pv = PV_Numbers::lockForUpdate()->find($transaction->pv_id);
            // transcode reads code/yy/number; only roll back if this was the last number issued.
            if ($pv && $pv->increment > 0 && preg_match('#/(\d+)$#', $transaction->transcode, $m) && (int) $m[1] === (int) $pv->increment) {
                $pv->increment -= 1;
                $pv->save();
            }
        }
        $transaction->cheque_no = null;
        $transaction->transcode = null;
    }

    /** Front desk corrects the payee, amount and description before bank advice. */
    public function fd_edit_transaction(Request $request)
    {
        $transaction = Transaction::find($request->id);
        if (!$transaction) {
            return response()->json(['error' => 'Transaction not found.'], 404);
        }
        if (!in_array($transaction->status, self::EDITABLE_STATUSES, true)) {
            return response()->json(['error' => 'This transaction is already on bank advice and can no longer be edited.'], 409);
        }

        $data = $request->validate([
            'payee_id' => 'required|integer|exists:payees,id',
            'amount' => 'required|numeric|min:0.01|max:9999999999999',
            'narration' => 'nullable|string|max:191',
            'account_type_id' => 'required|integer|exists:account_types,id',
            'account_sub_id' => 'nullable|integer|exists:account_subs,id',
            'cheque_no' => 'nullable|string|max:30',
            'date' => 'nullable|date',
            'v_date' => 'nullable|date',
        ]);
        $this->transactionRepository->update($data, $transaction->id);

        Flash::success('Transaction updated successfully.');

        return response()->json(['success' => 'Transaction updated successfully']);
    }
    public function getCompleteTrans(Request $request)
    {
        [$transactions, $term] = $this->transactionQueue($request, 'BANK_DETAILS_ADDED');
        return view('admin.dashboard.f_pend_trans', compact('transactions', 'term'));
    }

    public function generatePv(Request $request)
    {
        $pv = PV_Numbers::where('code', $request->pv)->where('branch_id', $request->branch_id)->first();
        $finYear = FinancialYear::latest('id')->first();
        if (!$pv) {
            return response()->json(['error' => 'That PV format is not set up for this branch.'], 422);
        }
        if (!$finYear) {
            return response()->json(['error' => 'Add a financial year under Setup before generating PV numbers.'], 422);
        }
        $transaction_pv = $pv->code . "/" . substr($finYear->end, -2) . "/" . ($pv->increment + 1);
        $transaction = Transaction::findOrFail($request->id);
        $transaction->pv_id = $pv->id;
        $transaction->save();
        return response()->json(['success' => ['pv' => $pv, 'transaction_pv' => $transaction_pv]]);
    }

    public function getAccountSub(Request $request)
    {
        $account_type = AccountType::findOrFail($request->account_type);
        $account_subs = $account_type->subs()->get();
        return response()->json(['success' => ['account_subs' => $account_subs]]);
    }

     public function getEstateTransactions(Request $request){
        $results = array();
        $esTransactions = Transaction::join('account_subs','account_subs.id','=','transactions.account_sub_id')
            ->join('payees','payees.id','=','transactions.payee_id')
            ->where('isEstate',1)
            ->get(['amount','narration', 'status','payees.name as payee_name','account_subs.name'])
            ->groupBy(function ($data){
                return $data->name;
            });

        foreach($esTransactions as $transaction){
            foreach ($transaction as $item){
                if($item['status'] == 'ADVICE_SENT' || $item['status'] == 'COMPLETED'){
                    $item['status' ]= 'PAYEE PAID';
                }else{
                    $item['status']= 'PENDING';
                }
            }

        }
        return response()->json([$esTransactions]);
    }


  public function approve_all(Request $request){
       $data = $request->validate([
           'trans' => 'required|array|min:1',
           'trans.*' => 'integer',
           'bank_id' => 'required|integer',
           'branch_id' => 'required|integer',
           'bank_account_id' => 'required|integer',
       ], [
           'trans.required' => 'Select at least one transaction.',
       ]);

       $account = BankAccount::find($data['bank_account_id']);
       if (!$account || (int) $account->bank_id !== (int) $data['bank_id'] || (int) $account->branch_id !== (int) $data['branch_id']) {
           return response()->json(['message' => 'That account does not belong to the selected bank and branch.'], 422);
       }

       $isOnline = $request->is_online == 'on' ? 'YES' : 'NO';

       $updated = DB::transaction(function () use ($data, $isOnline) {
           $transactions = Transaction::whereIn('id', array_values($data['trans']))
               ->where('status', 'PENDING')
               ->lockForUpdate()
               ->get();

           foreach ($transactions as $transaction) {
               $transaction->bank_id = $data['bank_id'];
               $transaction->branch_id = $data['branch_id'];
               $transaction->bank_account_id = $data['bank_account_id'];
               $transaction->status = 'BANK_DETAILS_ADDED';
               $transaction->is_online = $isOnline;
               $transaction->save();
           }

           return $transactions->count();
       });

       if ($updated === 0) {
           return response()->json(['message' => 'None of the selected transactions are still pending.'], 422);
        }

       $message = $updated === 1 ? '1 transaction allocated to account ' : $updated.' transactions allocated to account ';
       $message .= $account->account_number.'.';
       // A selection kept across pages can include items someone else has handled since.
       $skipped = count(array_unique($data['trans'])) - $updated;
       if ($skipped > 0) {
           $message .= ' '.$skipped.' '.($skipped === 1 ? 'was' : 'were').' no longer pending and '.($skipped === 1 ? 'was' : 'were').' skipped.';
       }
       Flash::success($message);

       return response()->json(['success' => $message, 'updated' => $updated, 'skipped' => $skipped]);
    }





}
