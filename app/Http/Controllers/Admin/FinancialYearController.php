<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\FinancialYearDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateFinancialYearRequest;
use App\Http\Requests\Admin\UpdateFinancialYearRequest;
use App\Models\Admin\PV_Numbers;
use App\Models\Admin\References;
use App\Repositories\Admin\FinancialYearRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class FinancialYearController extends AppBaseController
{
    /** @var  FinancialYearRepository */
    private $financialYearRepository;

    public function __construct(FinancialYearRepository $financialYearRepo)
    {
        $this->financialYearRepository = $financialYearRepo;
    }

    /**
     * Display a listing of the FinancialYear.
     *
     * @param FinancialYearDataTable $financialYearDataTable
     * @return Response
     */
    public function index(FinancialYearDataTable $financialYearDataTable)
    {
        return $financialYearDataTable->render('admin.financial_years.index');
    }

    /**
     * Show the form for creating a new FinancialYear.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.financial_years.create');
    }

    /**
     * Store a newly created FinancialYear in storage.
     *
     * @param CreateFinancialYearRequest $request
     *
     * @return Response
     */
    public function store(CreateFinancialYearRequest $request)
    {
        $input = $request->all();

        $financialYear = $this->financialYearRepository->create($input);
        if($financialYear->id != 1){
            $references = References::all();
            $pvs = PV_Numbers::all();
            foreach ($references as $reference){
                $reference->increment = 0;
                $reference->save();
            }
            foreach ($pvs as $pv){
                $pv->increment = 0;
                $pv->save();
            }
        }


        Flash::success('Financial Year saved successfully.');

        return redirect(route('admin.financialYears.index'));
    }

    /**
     * Display the specified FinancialYear.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            Flash::error('Financial Year not found');

            return redirect(route('admin.financialYears.index'));
        }

        return view('admin.financial_years.show')->with('financialYear', $financialYear);
    }

    /**
     * Show the form for editing the specified FinancialYear.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            Flash::error('Financial Year not found');

            return redirect(route('admin.financialYears.index'));
        }

        return view('admin.financial_years.edit')->with('financialYear', $financialYear);
    }

    /**
     * Update the specified FinancialYear in storage.
     *
     * @param  int              $id
     * @param UpdateFinancialYearRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateFinancialYearRequest $request)
    {
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            Flash::error('Financial Year not found');

            return redirect(route('admin.financialYears.index'));
        }

        $financialYear = $this->financialYearRepository->update($request->all(), $id);

        Flash::success('Financial Year updated successfully.');

        return redirect(route('admin.financialYears.index'));
    }

    /**
     * Remove the specified FinancialYear from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            Flash::error('Financial Year not found');

            return redirect(route('admin.financialYears.index'));
        }

        $this->financialYearRepository->delete($id);

        Flash::success('Financial Year deleted successfully.');

        return redirect(route('admin.financialYears.index'));
    }
}
