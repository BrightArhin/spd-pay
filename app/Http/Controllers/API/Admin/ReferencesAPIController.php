<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateReferencesAPIRequest;
use App\Http\Requests\API\Admin\UpdateReferencesAPIRequest;
use App\Models\Admin\References;
use App\Repositories\Admin\ReferencesRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\ReferencesResource;
use Response;

/**
 * Class ReferencesController
 * @package App\Http\Controllers\API\Admin
 */

class ReferencesAPIController extends AppBaseController
{
    /** @var  ReferencesRepository */
    private $referencesRepository;

    public function __construct(ReferencesRepository $referencesRepo)
    {
        $this->referencesRepository = $referencesRepo;
    }

    /**
     * Display a listing of the References.
     * GET|HEAD /references
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $references = $this->referencesRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(ReferencesResource::collection($references), 'References retrieved successfully');
    }

    /**
     * Store a newly created References in storage.
     * POST /references
     *
     * @param CreateReferencesAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateReferencesAPIRequest $request)
    {
        $input = $request->all();

        $references = $this->referencesRepository->create($input);

        return $this->sendResponse(new ReferencesResource($references), 'References saved successfully');
    }

    /**
     * Display the specified References.
     * GET|HEAD /references/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var References $references */
        $references = $this->referencesRepository->find($id);

        if (empty($references)) {
            return $this->sendError('References not found');
        }

        return $this->sendResponse(new ReferencesResource($references), 'References retrieved successfully');
    }

    /**
     * Update the specified References in storage.
     * PUT/PATCH /references/{id}
     *
     * @param int $id
     * @param UpdateReferencesAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateReferencesAPIRequest $request)
    {
        $input = $request->all();

        /** @var References $references */
        $references = $this->referencesRepository->find($id);

        if (empty($references)) {
            return $this->sendError('References not found');
        }

        $references = $this->referencesRepository->update($input, $id);

        return $this->sendResponse(new ReferencesResource($references), 'References updated successfully');
    }

    /**
     * Remove the specified References from storage.
     * DELETE /references/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var References $references */
        $references = $this->referencesRepository->find($id);

        if (empty($references)) {
            return $this->sendError('References not found');
        }

        $references->delete();

        return $this->sendSuccess('References deleted successfully');
    }
}
