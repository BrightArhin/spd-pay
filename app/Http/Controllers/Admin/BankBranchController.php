<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankBranchDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankBranchRequest;
use App\Http\Requests\Admin\UpdateBankBranchRequest;
use App\Repositories\Admin\BankBranchRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class BankBranchController extends AppBaseController
{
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

    /**
     * Show the form for creating a new BankBranch.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.bank_branches.create');
    }

    /**
     * Store a newly created BankBranch in storage.
     *
     * @param CreateBankBranchRequest $request
     *
     * @return Response
     */
    public function store(CreateBankBranchRequest $request)
    {
        $input = $request->all();

        $bankBranch = $this->bankBranchRepository->create($input);

        Flash::success('Bank Branch saved successfully.');

        return redirect(route('admin.bankBranches.index'));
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

    /**
     * Show the form for editing the specified BankBranch.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            Flash::error('Bank Branch not found');

            return redirect(route('admin.bankBranches.index'));
        }

        return view('admin.bank_branches.edit')->with('bankBranch', $bankBranch);
    }

    /**
     * Update the specified BankBranch in storage.
     *
     * @param  int              $id
     * @param UpdateBankBranchRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankBranchRequest $request)
    {
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            Flash::error('Bank Branch not found');

            return redirect(route('admin.bankBranches.index'));
        }

        $bankBranch = $this->bankBranchRepository->update($request->all(), $id);

        Flash::success('Bank Branch updated successfully.');

        return redirect(route('admin.bankBranches.index'));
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

        $this->bankBranchRepository->delete($id);

        Flash::success('Bank Branch deleted successfully.');

        return redirect(route('admin.bankBranches.index'));
    }
}
