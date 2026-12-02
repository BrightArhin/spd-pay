<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankAccountDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankAccountRequest;
use App\Http\Requests\Admin\UpdateBankAccountRequest;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Transaction;
use App\Repositories\Admin\BankAccountRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;
use Illuminate\Http\Request;

class BankAccountController extends AppBaseController
{
    /** @var  BankAccountRepository */
    private $bankAccountRepository;

    public function __construct(BankAccountRepository $bankAccountRepo)
    {
        $this->bankAccountRepository = $bankAccountRepo;
    }

    /**
     * Display a listing of the BankAccount.
     *
     * @param BankAccountDataTable $bankAccountDataTable
     * @return Response
     */
    public function index(BankAccountDataTable $bankAccountDataTable)
    {
        return $bankAccountDataTable->render('admin.bank_accounts.index');
    }

    /**
     * Show the form for creating a new BankAccount.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.bank_accounts.create');
    }

    /**
     * Store a newly created BankAccount in storage.
     *
     * @param CreateBankAccountRequest $request
     *
     * @return Response
     */
    public function store(CreateBankAccountRequest $request)
    {
        $input = $request->all();

        $bankAccount = $this->bankAccountRepository->create($input);

        Flash::success('Bank Account saved successfully.');

        return redirect(route('admin.bankAccounts.index'));
    }

    /**
     * Display the specified BankAccount.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $bankAccount = $this->bankAccountRepository->find($id);

        if (empty($bankAccount)) {
            Flash::error('Bank Account not found');

            return redirect(route('admin.bankAccounts.index'));
        }

        return view('admin.bank_accounts.show')->with('bankAccount', $bankAccount);
    }

    /**
     * Show the form for editing the specified BankAccount.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $bankAccount = $this->bankAccountRepository->find($id);

        if (empty($bankAccount)) {
            Flash::error('Bank Account not found');

            return redirect(route('admin.bankAccounts.index'));
        }

        return view('admin.bank_accounts.edit')->with('bankAccount', $bankAccount);
    }

    /**
     * Update the specified BankAccount in storage.
     *
     * @param  int              $id
     * @param UpdateBankAccountRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankAccountRequest $request)
    {
        $bankAccount = $this->bankAccountRepository->find($id);

        if (empty($bankAccount)) {
            Flash::error('Bank Account not found');

            return redirect(route('admin.bankAccounts.index'));
        }

        $bankAccount = $this->bankAccountRepository->update($request->all(), $id);

        Flash::success('Bank Account updated successfully.');

        return redirect(route('admin.bankAccounts.index'));
    }

    /**
     * Remove the specified BankAccount from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $bankAccount = $this->bankAccountRepository->find($id);

        if (empty($bankAccount)) {
            Flash::error('Bank Account not found');

            return redirect(route('admin.bankAccounts.index'));
        }

        $this->bankAccountRepository->delete($id);

        Flash::success('Bank Account deleted successfully.');

        return redirect(route('admin.bankAccounts.index'));
    }

    public function getLatestChequeNo(Request $request){
        try{
            $bank_account = BankAccount::findOrFail($request->bank_account_id);
            return response()->json(['latest'=>$bank_account->current_cheque_no]);

        }catch (\Exception $exception){
            return response()->json(['error'=>$exception->getMessage()]);
        }

    }


}
