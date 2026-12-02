<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateAccountSubAPIRequest;
use App\Http\Requests\API\Admin\UpdateAccountSubAPIRequest;
use App\Models\Admin\AccountSub;
use App\Repositories\Admin\AccountSubRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\AccountSubResource;
use Response;

/**
 * Class AccountSubController
 * @package App\Http\Controllers\API\Admin
 */

class AccountSubAPIController extends AppBaseController
{
    /** @var  AccountSubRepository */
    private $accountSubRepository;

    public function __construct(AccountSubRepository $accountSubRepo)
    {
        $this->accountSubRepository = $accountSubRepo;
    }

    /**
     * Display a listing of the AccountSub.
     * GET|HEAD /accountSubs
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $accountSubs = $this->accountSubRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(AccountSubResource::collection($accountSubs), 'Account Subs retrieved successfully');
    }

    /**
     * Store a newly created AccountSub in storage.
     * POST /accountSubs
     *
     * @param CreateAccountSubAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateAccountSubAPIRequest $request)
    {
        $input = $request->all();

        $accountSub = $this->accountSubRepository->create($input);

        return $this->sendResponse(new AccountSubResource($accountSub), 'Account Sub saved successfully');
    }

    /**
     * Display the specified AccountSub.
     * GET|HEAD /accountSubs/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var AccountSub $accountSub */
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            return $this->sendError('Account Sub not found');
        }

        return $this->sendResponse(new AccountSubResource($accountSub), 'Account Sub retrieved successfully');
    }

    /**
     * Update the specified AccountSub in storage.
     * PUT/PATCH /accountSubs/{id}
     *
     * @param int $id
     * @param UpdateAccountSubAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAccountSubAPIRequest $request)
    {
        $input = $request->all();

        /** @var AccountSub $accountSub */
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            return $this->sendError('Account Sub not found');
        }

        $accountSub = $this->accountSubRepository->update($input, $id);

        return $this->sendResponse(new AccountSubResource($accountSub), 'AccountSub updated successfully');
    }

    /**
     * Remove the specified AccountSub from storage.
     * DELETE /accountSubs/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var AccountSub $accountSub */
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            return $this->sendError('Account Sub not found');
        }

        $accountSub->delete();

        return $this->sendSuccess('Account Sub deleted successfully');
    }
}
