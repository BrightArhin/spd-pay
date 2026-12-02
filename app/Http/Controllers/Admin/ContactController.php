<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ContactDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateContactRequest;
use App\Http\Requests\Admin\UpdateContactRequest;
use App\Repositories\Admin\ContactRepository;
use App\Http\Controllers\Admin\Concerns\ManagedInBankSetup;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Response;

class ContactController extends AppBaseController
{
    use ManagedInBankSetup;

    /** @var  ContactRepository */
    private $contactRepository;

    public function __construct(ContactRepository $contactRepo)
    {
        $this->contactRepository = $contactRepo;
    }

    /**
     * Display a listing of the Contact.
     *
     * @param ContactDataTable $contactDataTable
     * @return Response
     */
    public function index(ContactDataTable $contactDataTable)
    {
        return $contactDataTable->render('admin.contacts.index');
    }

    public function create()
    {
        return $this->toBankSetup();
    }

    public function store(Request $request)
    {
        return $this->toBankSetup();
    }

    /**
     * Display the specified Contact.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $contact = $this->contactRepository->find($id);

        if (empty($contact)) {
            Flash::error('Contact not found');

            return redirect(route('admin.contacts.index'));
        }

        return view('admin.contacts.show')->with('contact', $contact);
    }

    public function edit($id)
    {
        return $this->toBankSetup('contacts', $id);
    }

    public function update($id, Request $request)
    {
        return $this->toBankSetup('contacts', $id);
    }

    /**
     * Remove the specified Contact from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $contact = $this->contactRepository->find($id);

        if (empty($contact)) {
            Flash::error('Contact not found');

            return redirect(route('admin.contacts.index'));
        }

        $this->contactRepository->delete($id);

        Flash::success('Contact deleted successfully.');

        return redirect(route('admin.contacts.index'));
    }
}
