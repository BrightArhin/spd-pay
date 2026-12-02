<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankBranchDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankBranchRequest;
use App\Http\Requests\Admin\UpdateBankBranchRequest;
use App\Repositories\Admin\BankBranchRepository;
use App\Http\Controllers\Admin\Concerns\ManagedInBankSetup;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Response;

class BankBranchController extends AppBaseController
{
    use ManagedInBankSetup;

    /** @var  BankBranchRepository */
    private $bankBranchRepository;

    public function __construct(BankBranchRepository $bankBranchRepo)
    {
        $this->bankBranchRepository = $bankBranchRepo;
    }

    /**
     * Display a listing of the BankBranch.
     *
     * @param BankBranchDataTable $bankBranchDataTable
     * @return Response
     */
    public function index(BankBranchDataTable $bankBranchDataTable)
    {
        return $bankBranchDataTable->render('admin.bank_branches.index');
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
     * Display the specified BankBranch.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            Flash::error('Bank Branch not found');

            return redirect(route('admin.bankBranches.index'));
        }

        return view('admin.bank_branches.show')->with('bankBranch', $bankBranch);
    }

    public function edit($id)
    {
        return $this->toBankSetup('bank_branches', $id);
    }

    public function update($id, Request $request)
    {
        return $this->toBankSetup('bank_branches', $id);
    }

    /**
     * Remove the specified BankBranch from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            Flash::error('Bank Branch not found');

            return redirect(route('admin.bankBranches.index'));
        }

        $scope = ['bank_id' => $bankBranch->bank_id, 'branch_id' => $bankBranch->branch_id];
        $uses = array_filter(\App\Support\Usage::bankBranchCounts((int) $bankBranch->bank_id, (int) $bankBranch->branch_id));
        if ($uses) {
            Flash::error('This bank branch has ' . \App\Support\Usage::describe($uses) . ', so it can\'t be removed.');

            return redirect(route('admin.bankBranches.index'));
        }

        \DB::table('contacts')->where($scope)->delete();
        $this->bankBranchRepository->delete($id);

        Flash::success('Bank Branch deleted successfully.');

        return redirect(route('admin.bankBranches.index'));
    }
}
