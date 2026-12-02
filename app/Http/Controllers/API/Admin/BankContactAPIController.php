<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Requests\API\Admin\CreateBankContactAPIRequest;
use App\Http\Requests\API\Admin\UpdateBankContactAPIRequest;
use App\Models\Admin\BankContact;
use App\Repositories\Admin\BankContactRepository;
use Illuminate\Http\Request;
use App\Http\Controllers\AppBaseController;
use App\Http\Resources\Admin\BankContactResource;
use Response;

/**
 * Class BankContactController
 * @package App\Http\Controllers\API\Admin
 */

class BankContactAPIController extends AppBaseController
{
    /** @var  BankContactRepository */
    private $bankContactRepository;

    public function __construct(BankContactRepository $bankContactRepo)
    {
        $this->bankContactRepository = $bankContactRepo;
    }

    /**
     * Display a listing of the BankContact.
     * GET|HEAD /bankContacts
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $bankContacts = $this->bankContactRepository->all(
            $request->except(['skip', 'limit']),
            $request->get('skip'),
            $request->get('limit')
        );

        return $this->sendResponse(BankContactResource::collection($bankContacts), 'Bank Contacts retrieved successfully');
    }

    /**
     * Store a newly created BankContact in storage.
     * POST /bankContacts
     *
     * @param CreateBankContactAPIRequest $request
     *
     * @return Response
     */
    public function store(CreateBankContactAPIRequest $request)
    {
        $input = $request->all();

        $bankContact = $this->bankContactRepository->create($input);

        return $this->sendResponse(new BankContactResource($bankContact), 'Bank Contact saved successfully');
    }

    /**
     * Display the specified BankContact.
     * GET|HEAD /bankContacts/{id}
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        /** @var BankContact $bankContact */
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            return $this->sendError('Bank Contact not found');
        }

        return $this->sendResponse(new BankContactResource($bankContact), 'Bank Contact retrieved successfully');
    }

    /**
     * Update the specified BankContact in storage.
     * PUT/PATCH /bankContacts/{id}
     *
     * @param int $id
     * @param UpdateBankContactAPIRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankContactAPIRequest $request)
    {
        $input = $request->all();

        /** @var BankContact $bankContact */
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            return $this->sendError('Bank Contact not found');
        }

        $bankContact = $this->bankContactRepository->update($input, $id);

        return $this->sendResponse(new BankContactResource($bankContact), 'BankContact updated successfully');
    }

    /**
     * Remove the specified BankContact from storage.
     * DELETE /bankContacts/{id}
     *
     * @param int $id
     *
     * @throws \Exception
     *
     * @return Response
     */
    public function destroy($id)
    {
        /** @var BankContact $bankContact */
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            return $this->sendError('Bank Contact not found');
        }

        $bankContact->delete();

        return $this->sendSuccess('Bank Contact deleted successfully');
    }
}
