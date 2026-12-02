<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreatePV_NumbersAPIRequest;
use App\Http\Requests\API\Admin\UpdatePV_NumbersAPIRequest;
use App\Models\Admin\PV_Numbers;
use App\Repositories\Admin\PV_NumbersRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\PV_NumbersResource;
use Response;

/**
 * Class PV_NumbersController
 * @package App\Http\Controllers\API\Admin
 */

class PV_NumbersAPIController extends AppBaseController
{
    /** @var  PV_NumbersRepository */
    private $pVNumbersRepository;

    public function __construct(PV_NumbersRepository $pVNumbersRepo)
    {
        $this->pVNumbersRepository = $pVNumbersRepo;
    }

    /**
     * Display a listing of the PV_Numbers.
     * GET|HEAD /pVNumbers
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $pVNumbers = $this->pVNumbersRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(PV_NumbersResource::collection($pVNumbers), 'P V  Numbers retrieved successfully');
    }

    /**
     * Store a newly created PV_Numbers in storage.
     * POST /pVNumbers
     *
     * @param CreatePV_NumbersAPIRequest $request
     *
     * @return Response
     */
    public function store(CreatePV_NumbersAPIRequest $request)
    {
        $input = $request->all();

        $pVNumbers = $this->pVNumbersRepository->create($input);

        return $this->sendResponse(new PV_NumbersResource($pVNumbers), 'P V  Numbers saved successfully');
    }

    /**
     * Display the specified PV_Numbers.
     * GET|HEAD /pVNumbers/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var PV_Numbers $pVNumbers */
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            return $this->sendError('P V  Numbers not found');
        }

        return $this->sendResponse(new PV_NumbersResource($pVNumbers), 'P V  Numbers retrieved successfully');
    }

    /**
     * Update the specified PV_Numbers in storage.
     * PUT/PATCH /pVNumbers/{id}
     *
     * @param int $id
     * @param UpdatePV_NumbersAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdatePV_NumbersAPIRequest $request)
    {
        $input = $request->all();

        /** @var PV_Numbers $pVNumbers */
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            return $this->sendError('P V  Numbers not found');
        }

        $pVNumbers = $this->pVNumbersRepository->update($input, $id);

        return $this->sendResponse(new PV_NumbersResource($pVNumbers), 'PV_Numbers updated successfully');
    }

    /**
     * Remove the specified PV_Numbers from storage.
     * DELETE /pVNumbers/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var PV_Numbers $pVNumbers */
        $pVNumbers = $this->pVNumbersRepository->find($id);

        if (empty($pVNumbers)) {
            return $this->sendError('P V  Numbers not found');
        }

        $pVNumbers->delete();

        return $this->sendSuccess('P V  Numbers deleted successfully');
    }
}
