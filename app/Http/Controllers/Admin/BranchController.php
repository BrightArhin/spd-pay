<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BranchDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBranchRequest;
use App\Http\Requests\Admin\UpdateBranchRequest;
use App\Models\Admin\Bank;
use App\Models\Admin\Branch;
use Illuminate\Support\Facades\DB;
use App\Repositories\Admin\BranchRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class BranchController extends AppBaseController
{
    /** @var  BranchRepository */
    private $branchRepository;

    public function __construct(BranchRepository $branchRepo)
    {
        $this->branchRepository = $branchRepo;
    }

    /**
     * Display a listing of the Branch.
     *
     * @param BranchDataTable $branchDataTable
     * @return Response
     */
    public function index(BranchDataTable $branchDataTable)
    {
        return $branchDataTable->render('admin.branches.index');
    }

    /** Branches are added from a bank's setup page, where they are linked to that bank. */
    public function create()
    {
        Flash::info('Open a bank and use "Add branch" to add its branches.');

        return redirect(route('admin.banks.index'));
    }

    public function store(CreateBranchRequest $request)
    {
        return $this->create();
    }
    /**
     * Display the specified Branch.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $branch = $this->branchRepository->find($id);

        if (empty($branch)) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }

        return view('admin.branches.show')->with('branch', $branch);
    }

    /** Editing happens on the setup page of the bank the branch belongs to. */
    public function edit($id)
    {
        $branch = Branch::find($id);
        $bankId = $branch ? DB::table('bank_branches')->where('branch_id', $branch->id)->value('bank_id') : null;
        if (!$bankId) {
            Flash::error('Branch not found, or not linked to a bank.');

            return redirect(route('admin.branches.index'));
        }

        return redirect(route('admin.banks.setup', $bankId) . '#branch-' . $branch->id);
    }

    public function update($id, UpdateBranchRequest $request)
    {
        return $this->edit($id);
    }

    /** Deletes a branch only when nothing is recorded against it in any bank. */
    public function destroy($id)
    {
        $branch = Branch::find($id);
        if (!$branch) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }

        $uses = array_filter([
            'account' => DB::table('bank_accounts')->where('branch_id', $branch->id)->count(),
            'reference format' => DB::table('references')->where('branch_id', $branch->id)->count(),
            'PV format' => DB::table('p_v__numbers')->where('branch_id', $branch->id)->count(),
            'transaction' => DB::table('transactions')->where('branch_id', $branch->id)->count(),
            'advice' => DB::table('advices')->where('branch_id', $branch->id)->count(),
            'receipt' => DB::table('receipts')->where('branch', $branch->id)->count(),
            'balance entry' => DB::table('account_balances')->where('branch', $branch->id)->count(),
        ]);
        if ($uses) {
            Flash::error($branch->name . ' has ' . \App\Support\Usage::describe($uses) . ', so it can\'t be deleted.');

            return redirect(route('admin.branches.index'));
        }

        DB::transaction(function () use ($branch) {
            DB::table('contacts')->where('branch_id', $branch->id)->delete();
            DB::table('bank_branches')->where('branch_id', $branch->id)->delete();
            $branch->delete();
        });

        Flash::success('Branch deleted successfully.');

        return redirect(route('admin.branches.index'));
    }
}