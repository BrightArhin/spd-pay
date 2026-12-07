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
use Illuminate\Support\Facades\DB;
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

    public function store(CreateBankRequest $request)
    {
        $request->validate(['name' => 'required|string|max:100|unique:banks,name']);
        $bank = $this->bankRepository->create(['name' => trim($request->name)]);

        Flash::success('Bank saved. Now add its branches, accounts and contacts.');

        return redirect(route('admin.banks.setup', $bank->id));
    }

    /** The bank's setup page (branches, accounts, contacts, reference and PV formats). */
    public function show($id)
    {
        return redirect(route('admin.banks.setup', $id));
    }

    public function edit($id)
    {
        return redirect(route('admin.banks.setup', $id));
    }

    /** Renames the bank. Branches, accounts and contacts are managed on the setup page. */
    public function update($id, Request $request)
    {
        $bank = Bank::findOrFail($id);
        $request->validate(['name' => 'required|string|max:100|unique:banks,name,' . $bank->id], [], ['name' => 'bank name']);
        $bank->update(['name' => trim($request->name)]);

        Flash::success('Bank renamed to ' . $bank->name . '.');
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bank renamed to ' . $bank->name . '.']);
        }

        return redirect(route('admin.banks.setup', $bank->id));
    }

    /** Deletes a bank only when nothing has been recorded against it. */
    public function destroy($id, Request $request)
    {
        $bank = Bank::find($id);
        if (!$bank) {
            Flash::error('Bank not found');

            return redirect(route('admin.banks.index'));
        }

        $uses = array_filter([
            'account' => DB::table('bank_accounts')->where('bank_id', $bank->id)->count(),
            'transaction' => DB::table('transactions')->where('bank_id', $bank->id)->count(),
            'advice' => DB::table('advices')->where('bank_id', $bank->id)->count(),
            'receipt' => DB::table('receipts')->where('bank', $bank->id)->count(),
            'balance entry' => DB::table('account_balances')->where('bank', $bank->id)->count(),
        ]);
        if ($uses) {
            $message = $bank->name . ' has ' . \App\Support\Usage::describe($uses) . ', so it can\'t be deleted.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 409);
            }
            Flash::error($message);

            return redirect(route('admin.banks.index'));
        }

        DB::transaction(function () use ($bank) {
            $branchIds = DB::table('bank_branches')->where('bank_id', $bank->id)->pluck('branch_id');
            foreach (['contacts', 'references', 'p_v__numbers', 'bank_branches'] as $table) {
                DB::table($table)->where('bank_id', $bank->id)->delete();
            }
            // Branches nothing else refers to go too; shared or still-used ones stay.
            foreach ($branchIds as $branchId) {
                if (!\App\Support\Usage::branchReferenced((int) $branchId)) {
                    Branch::where('id', $branchId)->delete();
                }
            }
            $bank->delete();
        });

        Flash::success('Bank ' . $bank->name . ' deleted.');
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bank ' . $bank->name . ' deleted.', 'redirect' => route('admin.banks.index')]);
        }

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

        // A branch name (e.g. "Accra Main") is shared by several banks: only offer the chosen bank's accounts.
        $branch_accounts = $branch->accounts()
            ->when($request->filled('bank_id'), function ($q) use ($request) { $q->where('bank_id', (int) $request->bank_id); })
            ->get();
        $branch_references = $branch->references()
            ->when($request->filled('bank_id'), function ($q) use ($request) { $q->where('bank_id', (int) $request->bank_id); })
            ->get();

        return response()->json(['success' => ['bank_accounts' => $branch_accounts, 'references' => $branch_references]]);
    }

    public function getReferenceCode(Request $request)
    {
        $reference = References::where('code',$request->reference)
            ->where('branch_id',$request->branch_id)
            ->when($request->filled('bank_id'), function ($q) use ($request) { $q->where('bank_id', (int) $request->bank_id); })
            ->first();
        $financialYear = FinancialYear::latest('id')->first();
        if (!$reference || !$financialYear) {
            return response()->json(['error' => !$reference
                ? 'That reference format is not set up for this branch.'
                : 'Add a financial year under Setup before generating advice.'], 422);
        }
        $code = $reference->code;
        $increment = $reference->increment+1;
        $advice_reference = $code."/".$financialYear->end."/".$increment;
        return response()->json(['success'=>['reference'=>$reference, 'advice_reference'=>$advice_reference]]);

    }


}
