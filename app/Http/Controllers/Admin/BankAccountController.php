<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankAccountDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankAccountRequest;
use App\Http\Requests\Admin\UpdateBankAccountRequest;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Transaction;
use App\Repositories\Admin\BankAccountRepository;
use App\Http\Controllers\Admin\Concerns\ManagedInBankSetup;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;
use Illuminate\Http\Request;

class BankAccountController extends AppBaseController
{
    use ManagedInBankSetup;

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

    public function create()
    {
        return $this->toBankSetup();
    }

    public function store(Request $request)
    {
        return $this->toBankSetup();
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

    public function edit($id)
    {
        return $this->toBankSetup('bank_accounts', $id);
    }

    public function update($id, Request $request)
    {
        return $this->toBankSetup('bank_accounts', $id);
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

        $uses = array_filter([
            'transaction' => \DB::table('transactions')->where('bank_account_id', $id)->count(),
            'advice' => \DB::table('advices')->where('bank_account_id', $id)->count(),
            'receipt' => \DB::table('receipts')->where('bank_account', $id)->count(),
            'balance entry' => \DB::table('account_balances')->where('bank_account', $id)->count(),
        ]);
        if ($uses) {
            Flash::error('Account ' . $bankAccount->account_number . ' is used by '
                . \App\Support\Usage::describe($uses) . ', so it can\'t be deleted.');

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
