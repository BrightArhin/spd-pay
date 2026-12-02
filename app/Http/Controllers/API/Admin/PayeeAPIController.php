<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreatePayeeAPIRequest;
use App\Http\Requests\API\Admin\UpdatePayeeAPIRequest;
use App\Models\Admin\Payee;
use App\Repositories\Admin\PayeeRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\PayeeResource;
use Response;

/**
 * Class PayeeController
 * @package App\Http\Controllers\API\Admin
 */

class PayeeAPIController extends AppBaseController
{
    /** @var  PayeeRepository */
    private $payeeRepository;

    public function __construct(PayeeRepository $payeeRepo)
    {
        $this->payeeRepository = $payeeRepo;
    }

    /**
     * Display a listing of the Payee.
     * GET|HEAD /payees
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $payees = $this->payeeRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(PayeeResource::collection($payees), 'Payees retrieved successfully');
    }

    /**
     * Store a newly created Payee in storage.
     * POST /payees
     *
     * @param CreatePayeeAPIRequest $request
     *
     * @return Response
     */
    public function store(CreatePayeeAPIRequest $request)
    {
        $input = $request->all();

        $payee = $this->payeeRepository->create($input);

        return $this->sendResponse(new PayeeResource($payee), 'Payee saved successfully');
    }

    /**
     * Display the specified Payee.
     * GET|HEAD /payees/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var Payee $payee */
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            return $this->sendError('Payee not found');
        }

        return $this->sendResponse(new PayeeResource($payee), 'Payee retrieved successfully');
    }

    /**
     * Update the specified Payee in storage.
     * PUT/PATCH /payees/{id}
     *
     * @param int $id
     * @param UpdatePayeeAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdatePayeeAPIRequest $request)
    {
        $input = $request->all();

        /** @var Payee $payee */
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            return $this->sendError('Payee not found');
        }

        $payee = $this->payeeRepository->update($input, $id);

        return $this->sendResponse(new PayeeResource($payee), 'Payee updated successfully');
    }

    /**
     * Remove the specified Payee from storage.
     * DELETE /payees/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var Payee $payee */
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            return $this->sendError('Payee not found');
        }

        $payee->delete();

        return $this->sendSuccess('Payee deleted successfully');
    }
}
