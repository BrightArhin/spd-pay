<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BankContactDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBankContactRequest;
use App\Http\Requests\Admin\UpdateBankContactRequest;
use App\Repositories\Admin\BankContactRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class BankContactController extends AppBaseController
{
    /** @var  BankContactRepository */
    private $bankContactRepository;

    public function __construct(BankContactRepository $bankContactRepo)
    {
        $this->bankContactRepository = $bankContactRepo;
    }

    /**
     * Display a listing of the BankContact.
     *
     * @param BankContactDataTable $bankContactDataTable
     * @return Response
     */
    public function index(BankContactDataTable $bankContactDataTable)
    {
        return $bankContactDataTable->render('admin.bank_contacts.index');
    }

    /**
     * Show the form for creating a new BankContact.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.bank_contacts.create');
    }

    /**
     * Store a newly created BankContact in storage.
     *
     * @param CreateBankContactRequest $request
     *
     * @return Response
     */
    public function store(CreateBankContactRequest $request)
    {
        $input = $request->all();

        $bankContact = $this->bankContactRepository->create($input);

        Flash::success('Bank Contact saved successfully.');

        return redirect(route('admin.bankContacts.index'));
    }

    /**
     * Display the specified BankContact.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            Flash::error('Bank Contact not found');

            return redirect(route('admin.bankContacts.index'));
        }

        return view('admin.bank_contacts.show')->with('bankContact', $bankContact);
    }

    /**
     * Show the form for editing the specified BankContact.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            Flash::error('Bank Contact not found');

            return redirect(route('admin.bankContacts.index'));
        }

        return view('admin.bank_contacts.edit')->with('bankContact', $bankContact);
    }

    /**
     * Update the specified BankContact in storage.
     *
     * @param  int              $id
     * @param UpdateBankContactRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBankContactRequest $request)
    {
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            Flash::error('Bank Contact not found');

            return redirect(route('admin.bankContacts.index'));
        }

        $bankContact = $this->bankContactRepository->update($request->all(), $id);

        Flash::success('Bank Contact updated successfully.');

        return redirect(route('admin.bankContacts.index'));
    }

    /**
     * Remove the specified BankContact from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $bankContact = $this->bankContactRepository->find($id);

        if (empty($bankContact)) {
            Flash::error('Bank Contact not found');

            return redirect(route('admin.bankContacts.index'));
        }

        $this->bankContactRepository->delete($id);

        Flash::success('Bank Contact deleted successfully.');

        return redirect(route('admin.bankContacts.index'));
    }
}
