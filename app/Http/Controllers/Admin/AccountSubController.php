<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\AccountSubDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateAccountSubRequest;
use App\Http\Requests\Admin\UpdateAccountSubRequest;
use App\Repositories\Admin\AccountSubRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class AccountSubController extends AppBaseController
{
    /** @var  AccountSubRepository */
    private $accountSubRepository;

    public function __construct(AccountSubRepository $accountSubRepo)
    {
        $this->accountSubRepository = $accountSubRepo;
    }

    /**
     * Display a listing of the AccountSub.
     *
     * @param AccountSubDataTable $accountSubDataTable
     * @return Response
     */
    public function index(AccountSubDataTable $accountSubDataTable)
    {
        return $accountSubDataTable->render('admin.account_subs.index');
    }

    /**
     * Show the form for creating a new AccountSub.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.account_subs.create', ['accountTypes' => \App\Models\Admin\AccountType::orderBy('name')->pluck('name', 'id')]);
    }

    /**
     * Store a newly created AccountSub in storage.
     *
     * @param CreateAccountSubRequest $request
     *
     * @return Response
     */
    public function store(CreateAccountSubRequest $request)
    {
        $accountSub = $this->accountSubRepository->create(['name' => trim($request->name), 'account_type_id' => $request->account_type_id]);

        Flash::success('Account Sub saved successfully.');

        return redirect(route('admin.accountSubs.index'));
    }

    /**
     * Display the specified AccountSub.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            Flash::error('Account Sub not found');

            return redirect(route('admin.accountSubs.index'));
        }

        return view('admin.account_subs.show')->with('accountSub', $accountSub);
    }

    /**
     * Show the form for editing the specified AccountSub.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            Flash::error('Account Sub not found');

            return redirect(route('admin.accountSubs.index'));
        }

        return view('admin.account_subs.edit')->with('accountSub', $accountSub)
            ->with('accountTypes', \App\Models\Admin\AccountType::orderBy('name')->pluck('name', 'id'));
    }

    /**
     * Update the specified AccountSub in storage.
     *
     * @param  int              $id
     * @param UpdateAccountSubRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAccountSubRequest $request)
    {
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            Flash::error('Account Sub not found');

            return redirect(route('admin.accountSubs.index'));
        }

        $accountSub = $this->accountSubRepository->update(['name' => trim($request->name), 'account_type_id' => $request->account_type_id], $id);

        Flash::success('Account Sub updated successfully.');

        return redirect(route('admin.accountSubs.index'));
    }

    /**
     * Remove the specified AccountSub from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $accountSub = $this->accountSubRepository->find($id);

        if (empty($accountSub)) {
            Flash::error('Account Sub not found');

            return redirect(route('admin.accountSubs.index'));
        }

        $this->accountSubRepository->delete($id);

        Flash::success('Account Sub deleted successfully.');

        return redirect(route('admin.accountSubs.index'));
    }
}
