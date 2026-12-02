<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateFinancialYearAPIRequest;
use App\Http\Requests\API\Admin\UpdateFinancialYearAPIRequest;
use App\Models\Admin\FinancialYear;
use App\Repositories\Admin\FinancialYearRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\FinancialYearResource;
use Response;

/**
 * Class FinancialYearController
 * @package App\Http\Controllers\API\Admin
 */

class FinancialYearAPIController extends AppBaseController
{
    /** @var  FinancialYearRepository */
    private $financialYearRepository;

    public function __construct(FinancialYearRepository $financialYearRepo)
    {
        $this->financialYearRepository = $financialYearRepo;
    }

    /**
     * Display a listing of the FinancialYear.
     * GET|HEAD /financialYears
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $financialYears = $this->financialYearRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(FinancialYearResource::collection($financialYears), 'Financial Years retrieved successfully');
    }

    /**
     * Store a newly created FinancialYear in storage.
     * POST /financialYears
     *
     * @param CreateFinancialYearAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateFinancialYearAPIRequest $request)
    {
        $input = $request->all();

        $financialYear = $this->financialYearRepository->create($input);

        return $this->sendResponse(new FinancialYearResource($financialYear), 'Financial Year saved successfully');
    }

    /**
     * Display the specified FinancialYear.
     * GET|HEAD /financialYears/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var FinancialYear $financialYear */
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            return $this->sendError('Financial Year not found');
        }

        return $this->sendResponse(new FinancialYearResource($financialYear), 'Financial Year retrieved successfully');
    }

    /**
     * Update the specified FinancialYear in storage.
     * PUT/PATCH /financialYears/{id}
     *
     * @param int $id
     * @param UpdateFinancialYearAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateFinancialYearAPIRequest $request)
    {
        $input = $request->all();

        /** @var FinancialYear $financialYear */
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            return $this->sendError('Financial Year not found');
        }

        $financialYear = $this->financialYearRepository->update($input, $id);

        return $this->sendResponse(new FinancialYearResource($financialYear), 'FinancialYear updated successfully');
    }

    /**
     * Remove the specified FinancialYear from storage.
     * DELETE /financialYears/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var FinancialYear $financialYear */
        $financialYear = $this->financialYearRepository->find($id);

        if (empty($financialYear)) {
            return $this->sendError('Financial Year not found');
        }

        $financialYear->delete();

        return $this->sendSuccess('Financial Year deleted successfully');
    }
}
