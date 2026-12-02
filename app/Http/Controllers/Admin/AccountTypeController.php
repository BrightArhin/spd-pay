<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\AccountTypeDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateAccountTypeRequest;
use App\Http\Requests\Admin\UpdateAccountTypeRequest;
use App\Repositories\Admin\AccountTypeRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class AccountTypeController extends AppBaseController
{
    /** @var  AccountTypeRepository */
    private $accountTypeRepository;

    public function __construct(AccountTypeRepository $accountTypeRepo)
    {
        $this->accountTypeRepository = $accountTypeRepo;
    }

    /**
     * Display a listing of the AccountType.
     *
     * @param AccountTypeDataTable $accountTypeDataTable
     * @return Response
     */
    public function index(AccountTypeDataTable $accountTypeDataTable)
    {
        return $accountTypeDataTable->render('admin.account_types.index');
    }

    /**
     * Show the form for creating a new AccountType.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.account_types.create');
    }

    /**
     * Store a newly created AccountType in storage.
     *
     * @param CreateAccountTypeRequest $request
     *
     * @return Response
     */
    public function store(CreateAccountTypeRequest $request)
    {
        $accountType = $this->accountTypeRepository->create(['name' => trim($request->name)]);
        $this->addSubs($accountType, $request->subs);

        Flash::success('Account Type saved successfully.');

        return redirect(route('admin.accountTypes.index'));
    }

    /**
     * Display the specified AccountType.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            Flash::error('Account Type not found');

            return redirect(route('admin.accountTypes.index'));
        }

        return view('admin.account_types.show')->with('accountType', $accountType);
    }

    /**
     * Show the form for editing the specified AccountType.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            Flash::error('Account Type not found');

            return redirect(route('admin.accountTypes.index'));
        }

        $subs = $accountType->subs()->get();



        return view('admin.account_types.edit',compact(['accountType','subs']));
    }

    /**
     * Update the specified AccountType in storage.
     *
     * @param  int              $id
     * @param UpdateAccountTypeRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAccountTypeRequest $request)
    {
        $input = $request->all();

        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            Flash::error('Account Type not found');

            return redirect(route('admin.accountTypes.index'));
        }

        $accountType = $this->accountTypeRepository->update(['name' => trim($request->name)], $id);
        $this->addSubs($accountType, $request->subcategories);

        Flash::success('Account Type updated successfully.');

        return redirect(route('admin.accountTypes.index'));
    }

    /**
     * Remove the specified AccountType from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $accountType = $this->accountTypeRepository->find($id);

        if (empty($accountType)) {
            Flash::error('Account Type not found');

            return redirect(route('admin.accountTypes.index'));
        }
        if ($n = \DB::table('transactions')->where('account_type_id', $accountType->id)->count()) {
            Flash::error($accountType->name . ' is used by ' . \App\Support\Usage::describe(['transaction' => $n]) . ', so it can\'t be deleted.');

            return redirect(route('admin.accountTypes.index'));
        }
        $accountType->subs()->delete();
        $this->accountTypeRepository->delete($id);

        Flash::success('Account Type deleted successfully.');

        return redirect(route('admin.accountTypes.index'));
    }

    /** Adds comma-separated sub-categories, skipping blanks and names the type already has. */
    private function addSubs($accountType, ?string $list): void
    {
        $existing = $accountType->subs()->pluck('name')->map(function ($n) { return mb_strtolower($n); })->all();
        foreach (array_unique(array_filter(array_map('trim', explode(',', (string) $list)))) as $name) {
            if (!in_array(mb_strtolower($name), $existing, true)) {
                $accountType->subs()->create(['name' => $name]);
                $existing[] = mb_strtolower($name);
            }
        }
    }
}