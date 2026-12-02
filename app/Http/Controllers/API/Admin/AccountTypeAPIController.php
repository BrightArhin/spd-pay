<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateAccountTypeAPIRequest;
use App\Http\Requests\API\Admin\UpdateAccountTypeAPIRequest;
use App\Models\Admin\AccountType;
use App\Repositories\Admin\AccountTypeRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\AccountTypeResource;
use Response;

/**
 * Class AccountTypeController
 * @package App\Http\Controllers\API\Admin
 */

class AccountTypeAPIController extends AppBaseController
{
    /** @var  AccountTypeRepository */
    private $accountTypeRepository;

    public function __construct(AccountTypeRepository $accountTypeRepo)
    {
        $this->accountTypeRepository = $accountTypeRepo;
    }

    /**
     * Display a listing of the AccountType.
     * GET|HEAD /accountTypes
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $accountTypes = $this->accountTypeRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(AccountTypeResource::collection($accountTypes), 'Account Types retrieved successfully');
    }

    /**
     * Store a newly created AccountType in storage.
     * POST /accountTypes
     *
     * @param CreateAccountTypeAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateAccountTypeAPIRequest $request)
    {
        $input = $request->all();

        $accountType = $this->accountTypeRepository->create($input);

        return $this->sendResponse(new AccountTypeResource($accountType), 'Account Type saved successfully');
    }

    /**
     * Display the specified AccountType.
     * GET|HEAD /accountTypes/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var AccountType $accountType */
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            return $this->sendError('Account Type not found');
        }

        return $this->sendResponse(new AccountTypeResource($accountType), 'Account Type retrieved successfully');
    }

    /**
     * Update the specified AccountType in storage.
     * PUT/PATCH /accountTypes/{id}
     *
     * @param int $id
     * @param UpdateAccountTypeAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAccountTypeAPIRequest $request)
    {
        $input = $request->all();

        /** @var AccountType $accountType */
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            return $this->sendError('Account Type not found');
        }

        $accountType = $this->accountTypeRepository->update($input, $id);

        return $this->sendResponse(new AccountTypeResource($accountType), 'AccountType updated successfully');
    }

    /**
     * Remove the specified AccountType from storage.
     * DELETE /accountTypes/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var AccountType $accountType */
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            return $this->sendError('Account Type not found');
        }

        $accountType->delete();

        return $this->sendSuccess('Account Type deleted successfully');
    }
}
