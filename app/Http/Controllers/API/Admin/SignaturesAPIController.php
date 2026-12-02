<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateSignaturesAPIRequest;
use App\Http\Requests\API\Admin\UpdateSignaturesAPIRequest;
use App\Models\Admin\Signatures;
use App\Repositories\Admin\SignaturesRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\SignaturesResource;
use Response;

/**
 * Class SignaturesController
 * @package App\Http\Controllers\API\Admin
 */

class SignaturesAPIController extends AppBaseController
{
    /** @var  SignaturesRepository */
    private $signaturesRepository;

    public function __construct(SignaturesRepository $signaturesRepo)
    {
        $this->signaturesRepository = $signaturesRepo;
    }

    /**
     * Display a listing of the Signatures.
     * GET|HEAD /signatures
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $signatures = $this->signaturesRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(SignaturesResource::collection($signatures), 'Signatures retrieved successfully');
    }

    /**
     * Store a newly created Signatures in storage.
     * POST /signatures
     *
     * @param CreateSignaturesAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateSignaturesAPIRequest $request)
    {
        $input = $request->all();

        $signatures = $this->signaturesRepository->create($input);

        return $this->sendResponse(new SignaturesResource($signatures), 'Signatures saved successfully');
    }

    /**
     * Display the specified Signatures.
     * GET|HEAD /signatures/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var Signatures $signatures */
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            return $this->sendError('Signatures not found');
        }

        return $this->sendResponse(new SignaturesResource($signatures), 'Signatures retrieved successfully');
    }

    /**
     * Update the specified Signatures in storage.
     * PUT/PATCH /signatures/{id}
     *
     * @param int $id
     * @param UpdateSignaturesAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateSignaturesAPIRequest $request)
    {
        $input = $request->all();

        /** @var Signatures $signatures */
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            return $this->sendError('Signatures not found');
        }

        $signatures = $this->signaturesRepository->update($input, $id);

        return $this->sendResponse(new SignaturesResource($signatures), 'Signatures updated successfully');
    }

    /**
     * Remove the specified Signatures from storage.
     * DELETE /signatures/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var Signatures $signatures */
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            return $this->sendError('Signatures not found');
        }

        $signatures->delete();

        return $this->sendSuccess('Signatures deleted successfully');
    }
}
