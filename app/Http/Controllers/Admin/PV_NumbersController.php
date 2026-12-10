<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\PV_NumbersDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreatePV_NumbersRequest;
use App\Http\Requests\Admin\UpdatePV_NumbersRequest;
use App\Repositories\Admin\PV_NumbersRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class PV_NumbersController extends AppBaseController
{
    use \App\Http\Controllers\Admin\Concerns\ManagedInBankSetup;

    /** @var  PV_NumbersRepository */
    private $pVNumbersRepository;

    public function __construct(PV_NumbersRepository $pVNumbersRepo)
    {
        $this->pVNumbersRepository = $pVNumbersRepo;
    }

    /**
     * Display a listing of the PV_Numbers.
     *
     * @param PV_NumbersDataTable $pVNumbersDataTable
     * @return Response
     */
    public function index(PV_NumbersDataTable $pVNumbersDataTable)
    {
        return $pVNumbersDataTable->render('admin.p_v__numbers.index');
    }

    /** PV formats belong to a bank branch, so they are added on the bank's setup page. */
    public function create()
    {
        return $this->toBankSetup();
    }

    public function store(\Illuminate\Http\Request $request)
    {
        return $this->toBankSetup();
    }

    /**
     * Display the specified PV_Numbers.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            Flash::error('P V  Numbers not found');

            return redirect(route('admin.pVNumbers.index'));
        }

        return view('admin.p_v__numbers.show')->with('pVNumbers', $pVNumbers);
    }

    /**
     * Show the form for editing the specified PV_Numbers.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            Flash::error('P V  Numbers not found');

            return redirect(route('admin.pVNumbers.index'));
        }

        return view('admin.p_v__numbers.edit')->with('pVNumbers', $pVNumbers);
    }

    /**
     * Update the specified PV_Numbers in storage.
     *
     * @param  int              $id
     * @param UpdatePV_NumbersRequest $request
     *
     * @return Response
     */
    public function update($id, UpdatePV_NumbersRequest $request)
    {
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            Flash::error('P V  Numbers not found');

            return redirect(route('admin.pVNumbers.index'));
        }

        $pVNumbers = $this->pVNumbersRepository->update(['increment' => (int) $request->increment], $id);

        Flash::success('Last PV number for ' . $pVNumbers->code . ' set to ' . $pVNumbers->increment . '.');

        return redirect(route('admin.pVNumbers.index'));
    }

    /**
     * Remove the specified PV_Numbers from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            Flash::error('P V  Numbers not found');

            return redirect(route('admin.pVNumbers.index'));
        }

        $this->pVNumbersRepository->delete($id);

        Flash::success('P V  Numbers deleted successfully.');

        return redirect(route('admin.pVNumbers.index'));
    }
}
