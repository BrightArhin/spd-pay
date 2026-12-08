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

        $banks = Bank::get()->pluck('name', 'id');
        $currentBranch = $accountBalance->branch()->first();
        $currentAccount = $accountBalance->bank_account()->first();

        return view('admin.account__balances.edit', compact('accountBalance', 'banks', 'currentBranch', 'currentAccount'));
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

        $request->validate([
            'trans_type' => 'nullable|in:' . implode(',', array_merge([AccountLedger::INITIAL_DEPOSIT], array_keys(AccountLedger::SIGNS))),
            'bank_account' => 'nullable|integer|exists:bank_accounts,id',
            'amount' => 'nullable|numeric|min:0',
        ]);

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
