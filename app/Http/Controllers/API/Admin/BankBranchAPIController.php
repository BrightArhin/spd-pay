<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateBankBranchAPIRequest;
use App\Http\Requests\API\Admin\UpdateBankBranchAPIRequest;
use App\Models\Admin\BankBranch;
use App\Repositories\Admin\BankBranchRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\BankBranchResource;
use Response;

/**
 * Class BankBranchController
 * @package App\Http\Controllers\API\Admin
 */

class BankBranchAPIController extends AppBaseController
{
    /** @var  BankBranchRepository */
    private $bankBranchRepository;

    public function __construct(BankBranchRepository $bankBranchRepo)
    {
        $this->bankBranchRepository = $bankBranchRepo;
    }

    /**
     * Display a listing of the BankBranch.
     * GET|HEAD /bankBranches
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $bankBranches = $this->bankBranchRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(BankBranchResource::collection($bankBranches), 'Bank Branches retrieved successfully');
    }

    /**
     * Store a newly created BankBranch in storage.
     * POST /bankBranches
     *
     * @param CreateBankBranchAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateBankBranchAPIRequest $request)
    {
        $input = $request->all();

        $bankBranch = $this->bankBranchRepository->create($input);

        return $this->sendResponse(new BankBranchResource($bankBranch), 'Bank Branch saved successfully');
    }

    /**
     * Display the specified BankBranch.
     * GET|HEAD /bankBranches/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var BankBranch $bankBranch */
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            return $this->sendError('Bank Branch not found');
        }

        return $this->sendResponse(new BankBranchResource($bankBranch), 'Bank Branch retrieved successfully');
    }

    /**
     * Update the specified BankBranch in storage.
     * PUT/PATCH /bankBranches/{id}
     *
     * @param int $id
     * @param UpdateBankBranchAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankBranchAPIRequest $request)
    {
        $input = $request->all();

        /** @var BankBranch $bankBranch */
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            return $this->sendError('Bank Branch not found');
        }

        $bankBranch = $this->bankBranchRepository->update($input, $id);

        return $this->sendResponse(new BankBranchResource($bankBranch), 'BankBranch updated successfully');
    }

    /**
     * Remove the specified BankBranch from storage.
     * DELETE /bankBranches/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var BankBranch $bankBranch */
        $bankBranch = $this->bankBranchRepository->find($id);

        if (empty($bankBranch)) {
            return $this->sendError('Bank Branch not found');
        }

        $bankBranch->delete();

        return $this->sendSuccess('Bank Branch deleted successfully');
    }
}
