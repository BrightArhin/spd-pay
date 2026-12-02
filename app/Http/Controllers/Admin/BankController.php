<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankRequest;
use App\Http\Requests\Admin\UpdateBankRequest;
use App\Models\Admin\Bank;
use App\Models\Admin\Branch;
use App\Models\Admin\FinancialYear;
use App\Models\Admin\References;
use App\Models\Admin\Transaction;
use App\Repositories\Admin\BankRepository;
use Laracasts\Flash\Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Response;

class BankController extends AppBaseController
{
    /** @var  BankRepository */
    private $bankRepository;

    public function __construct(BankRepository $bankRepo)
    {
        $this->bankRepository = $bankRepo;
    }

    /**
     * Display a listing of the Bank.
     *
     * @param BankDataTable $bankDataTable
     * @return Response
     */
    public function index(BankDataTable $bankDataTable)
    {
        return $bankDataTable->render('admin.banks.index');
    }

    /**
     * Show the form for creating a new Bank.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.banks.create');
    }

    /**
     * Store a newly created Bank in storage.
     *
     * @param CreateBankRequest $request
     *
     * @return Response
     */
    public function store(CreateBankRequest $request)
    {
        $input = $request->all();

        $bank = $this->bankRepository->create($input);
//        $branches = explode(',', $request->branch);
//        $accounts = explode(',',$request->account_number);
//        $contacts = explode(',',$request->contact);
//        foreach ($accounts as $account){
//            $bank->accounts()->create(['account_number'=>$account]);
//        }
//        foreach($branches as $branch){
//            $bank->branches()->create(['name'=>$branch]);
//        }
//
//        foreach($contacts as $contact){
//            $bank->contacts()->create(['email'=>$contact]);
//        }


        Flash::success('Bank saved successfully.');

        return redirect(route('admin.banks.index'));
    }

    /**
     * Display the specified Bank.
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $bank = $this->bankRepository->find($id);

        if (empty($bank)) {
            Flash::error('Bank not found');

            return redirect(route('admin.banks.index'));
        }

        return view('admin.banks.show')->with('bank', $bank);
    }

    /**
     * Show the form for editing the specified Bank.
     *
     * @param int $id
     *
     * @return Response
     */
    public function edit($id)
    {

        $bank = $this->bankRepository->find($id);

        if (empty($bank)) {
            Flash::error('Bank not found');

            return redirect(route('admin.banks.index'));
        }

        $bank_accounts = $bank->accounts()->get();
        $bank_branches = $bank->branches()->get();
        $bank_contacts = $bank->contacts()->get();
        $accounts = array();
        $branches = array();
        $contacts = array();
        foreach ($bank_accounts as $account) {
            array_push($accounts, $account->account_number);
        }

        foreach ($bank_branches as $branch) {
            array_push($branches, $branch->name);
        }

        foreach ($bank_contacts as $contact) {
            array_push($contact, $contact->email);
        }

        $the_branches = implode(',', $branches);
        $the_accounts = implode(',', $accounts);
        $the_contacts = implode(',', $contacts);
        return view('admin.banks.edit', compact(['bank', 'the_accounts', 'the_branches', 'the_contacts']));
    }

    /**
     * Update the specified Bank in storage.
     *
     * @param int $id
     * @param UpdateBankRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankRequest $request)
    {
        $input = $request->all();
        $relevant = $request->except(['branch', 'account_number', 'contact']);
        $bank = $this->bankRepository->find($id);

        if (empty($bank)) {
            Flash::error('Bank not found');

            return redirect(route('admin.banks.index'));
        }
        $bank = $this->bankRepository->update($relevant, $id);

        if (array_key_exists('branch', $input)) {
            $bank->branches()->delete();
            $branches = explode(',', $input['branch']);
            foreach ($branches as $branch) {
                $bank->branches()->create(['name' => $branch]);
            }

        }

        if (array_key_exists('account_number', $input)) {
            $bank->accounts()->delete();
            $accounts = explode(',', $input['account_number']);
            foreach ($accounts as $account) {
                $bank->accounts()->create(['account_number' => $account]);
            }

        }

        if (array_key_exists('contact', $input)) {
            $bank->contacts()->delete();
            $contacts = explode(',', $input['account_number']);
            foreach ($contacts as $contact) {
                $bank->contacts()->create(['email' => $contact]);
            }

        }


        Flash::success('Bank updated successfully.');

        return redirect(route('admin.banks.index'));
    }

    /**
     * Remove the specified Bank from storage.
     *
     * @param int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $bank = $this->bankRepository->find($id);

        if (empty($bank)) {
            Flash::error('Bank not found');

            return redirect(route('admin.banks.index'));
        }


        $bank->branches()->delete();
        $this->bankRepository->delete($id);

        Flash::success('Bank deleted successfully.');

        return redirect(route('admin.banks.index'));
    }

    public function getBankBranches(Request $request)
    {
        $bank = Bank::findOrFail($request->bank_id);

//        $bank_accounts = $bank->accounts()->get();
        $bank_branches = $bank->branches()->get();

        return response()->json(['success' => ['branches' => $bank_branches]]);

    }

    public function getBankAccounts(Request $request)
    {
        $branch = Branch::findOrFail($request->branch_id);

        $branch_accounts = $branch->accounts()->get();
        $branch_references = $branch->references()->get();

        return response()->json(['success' => ['bank_accounts' => $branch_accounts, 'references' => $branch_references]]);
    }

    public function getReferenceCode(Request $request)
    {
        $reference = References::where('code',$request->reference)
            ->where('branch_id',$request->branch_id)
            ->first();
        $financialYear = FinancialYear::latest('id')->first();
        $code = $reference->code;
        $increment = $reference->increment+1;
        $advice_reference = $code."/".$financialYear->end."/".$increment;
        return response()->json(['success'=>['reference'=>$reference, 'advice_reference'=>$advice_reference]]);

    }


}
