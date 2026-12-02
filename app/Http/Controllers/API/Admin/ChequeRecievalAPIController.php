<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateChequeRecievalAPIRequest;
use App\Http\Requests\API\Admin\UpdateChequeRecievalAPIRequest;
use App\Models\Admin\ChequeRecieval;
use App\Repositories\Admin\ChequeRecievalRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\ChequeRecievalResource;
use Response;

/**
 * Class ChequeRecievalController
 * @package App\Http\Controllers\API\Admin
 */

class ChequeRecievalAPIController extends AppBaseController
{
    /** @var  ChequeRecievalRepository */
    private $chequeRecievalRepository;

    public function __construct(ChequeRecievalRepository $chequeRecievalRepo)
    {
        $this->chequeRecievalRepository = $chequeRecievalRepo;
    }

    /**
     * Display a listing of the ChequeRecieval.
     * GET|HEAD /chequeRecievals
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $chequeRecievals = $this->chequeRecievalRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(ChequeRecievalResource::collection($chequeRecievals), 'Cheque Recievals retrieved successfully');
    }

    /**
     * Store a newly created ChequeRecieval in storage.
     * POST /chequeRecievals
     *
     * @param CreateChequeRecievalAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateChequeRecievalAPIRequest $request)
    {
        $input = $request->all();

        $chequeRecieval = $this->chequeRecievalRepository->create($input);

        return $this->sendResponse(new ChequeRecievalResource($chequeRecieval), 'Cheque Recieval saved successfully');
    }

    /**
     * Display the specified ChequeRecieval.
     * GET|HEAD /chequeRecievals/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var ChequeRecieval $chequeRecieval */
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            return $this->sendError('Cheque Recieval not found');
        }

        return $this->sendResponse(new ChequeRecievalResource($chequeRecieval), 'Cheque Recieval retrieved successfully');
    }

    /**
     * Update the specified ChequeRecieval in storage.
     * PUT/PATCH /chequeRecievals/{id}
     *
     * @param int $id
     * @param UpdateChequeRecievalAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateChequeRecievalAPIRequest $request)
    {
        $input = $request->all();

        /** @var ChequeRecieval $chequeRecieval */
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            return $this->sendError('Cheque Recieval not found');
        }

        $chequeRecieval = $this->chequeRecievalRepository->update($input, $id);

        return $this->sendResponse(new ChequeRecievalResource($chequeRecieval), 'ChequeRecieval updated successfully');
    }

    /**
     * Remove the specified ChequeRecieval from storage.
     * DELETE /chequeRecievals/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var ChequeRecieval $chequeRecieval */
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            return $this->sendError('Cheque Recieval not found');
        }

        $chequeRecieval->delete();

        return $this->sendSuccess('Cheque Recieval deleted successfully');
    }
}
