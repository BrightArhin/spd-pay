<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\Account_BalanceDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateAccount_BalanceRequest;
use App\Models\Admin\Account_Balance;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\FinancialYear;
use App\Repositories\Admin\Account_BalanceRepository;
use App\Services\AccountLedger;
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
        $request->validate([
            'trans_type' => 'required|in:' . implode(',', array_merge([AccountLedger::INITIAL_DEPOSIT], array_keys(AccountLedger::SIGNS))),
            'bank_account' => 'required|integer|exists:bank_accounts,id',
            'amount' => 'required|numeric|min:0',
        ]);

        $fin_year = FinancialYear::latest()->first();

        AccountLedger::post([
            'bank_account' => (int) $request->bank_account,
            'bank' => $request->bank,
            'branch' => $request->branch,
            'amount' => $request->amount,
            'trans_type' => $request->trans_type,
            'description' => $request->remark,
            'financial_year' => optional($fin_year)->end,
        ]);

        Flash::success('Account  Balance saved successfully.');

        return redirect(route('admin.accountBalances.index'));
    }

    public function getReportForm(){
        $year = FinancialYear::latest()->first();
        $banks = Bank::get()->pluck('name', 'id');
        $end = $year ? (int) $year->end : (int) now()->year;
        $f_year = ($end - 1).'/'.$end;
        return view('admin.dashboard.account_summary', compact(['banks','f_year']));
    }

    /**
     * Daily cash book: for each account, balance b/f (end of the previous day), the day's
     * counted receipts and payments, and balance c/d (end of the day).
     * Balances are cumulative across financial years; "year" only labels the report.
     */
    public function all(Request $request)
    {
        $day = $request->date ? Carbon::parse($request->date) : Carbon::today();
        $end = $day->copy()->endOfDay();

        $accountIds = Account_Balance::where('created_at', '<=', $end)->distinct()->pluck('bank_account');
        if ($accountIds->isEmpty()) {
            return response()->json(['error' => 'No records found for the search criteria']);
        }

        $report = [];
        $accounts = BankAccount::with(['bank', 'branch'])->whereIn('id', $accountIds)->orderBy('account_number')->get();
        foreach ($accounts as $account) {
            $summary = AccountLedger::dailySummary($account->id, $day);
            $report[$account->account_number] = [
                'bank' => optional($account->bank)->name,
                'branch' => optional($account->branch)->name,
                'account_number' => $account->account_number,
                'payments' => number_format($summary['payments'] / 100, 2),
                'receipts' => number_format($summary['receipts'] / 100, 2),
                'balance_bf' => number_format($summary['bf'] / 100, 2),
                'balance_cd' => number_format($summary['cd'] / 100, 2),
            ];
        }

        return response()->json(['success' => $report]);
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
     * @param Request $request
     *
     * @return Response
     */
    public function update($id, Request $request)
    {
        $accountBalance = $this->accountBalanceRepository->find($id);

        if (empty($accountBalance)) {
            Flash::error('Account  Balance not found');

            return redirect(route('admin.accountBalances.index'));
        }

        $oldAccount = (int) $accountBalance->bank_account;
        // Running balances are derived, never taken from the form. Blank fields keep their value.
        $data = array_filter([
            'bank_account' => $request->bank_account,
            'bank' => $request->bank,
            'branch' => $request->branch,
            'trans_type' => $request->trans_type,
            'amount' => $request->amount,
            'description' => $request->input('remark', $request->description),
        ], function ($value) {
            return $value !== null && $value !== '';
        });
        $accountBalance = $this->accountBalanceRepository->update($data, $id);
        AccountLedger::recalculate($oldAccount);
        if ((int) $accountBalance->bank_account !== $oldAccount) {
            AccountLedger::recalculate((int) $accountBalance->bank_account);
        }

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

        $bankAccountId = (int) $accountBalance->bank_account;
        $this->accountBalanceRepository->delete($id);
        AccountLedger::recalculate($bankAccountId);

        Flash::success('Account  Balance deleted successfully.');

        return redirect(route('admin.accountBalances.index'));
    }
}
