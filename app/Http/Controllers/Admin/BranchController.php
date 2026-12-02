<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\BranchDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateBranchRequest;
use App\Http\Requests\Admin\UpdateBranchRequest;
use App\Models\Admin\Bank;
use App\Repositories\Admin\BranchRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class BranchController extends AppBaseController
{
    /** @var  BranchRepository */
    private $branchRepository;

    public function __construct(BranchRepository $branchRepo)
    {
        $this->branchRepository = $branchRepo;
    }

    /**
     * Display a listing of the Branch.
     *
     * @param BranchDataTable $branchDataTable
     * @return Response
     */
    public function index(BranchDataTable $branchDataTable)
    {
        return $branchDataTable->render('admin.branches.index');
    }

    /**
     * Show the form for creating a new Branch.
     *
     * @return Response
     */
    public function create()
    {
        $banks = Bank::get()->pluck('name','id');
        return view('admin.branches.create',compact(['banks']));
    }

    /**
     * Store a newly created Branch in storage.
     *
     * @param CreateBranchRequest $request
     *
     * @return Response
     */
    public function store(CreateBranchRequest $request)
    {

        $input = $request->except(['account','contact','reference','pv']);
        $bank = Bank::findOrFail($request->bank_id);
        $branch = $this->branchRepository->create($input);

        $bank->branches()->save($branch);

        $references = explode(',', $request->reference);
        $pvs = explode(',', $request->pv);
        $accounts = explode(',',$request->account_number);
        $contacts = explode(',',$request->contact);

        foreach ($accounts as $account){
            $branch->accounts()->create(['account_number'=>$account, 'bank_id'=>$request->bank_id]);
        }
        foreach($references as $reference){
            $branch->references()->create(['code'=>$reference, 'bank_id'=>$request->bank_id]);
        }

        foreach($pvs as $pv){
            $branch->pvs()->create(['code'=>$pv, 'bank_id'=>$request->bank_id]);
        }

        foreach($contacts as $contact){
            $branch->contacts()->create(['email'=>$contact, 'bank_id'=>$request->bank_id]);
        }


        Flash::success('Branch saved successfully.');

        return redirect(route('admin.branches.index'));
    }

    /**
     * Display the specified Branch.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $branch = $this->branchRepository->find($id);

        if (empty($branch)) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }

        return view('admin.branches.show')->with('branch', $branch);
    }

    /**
     * Show the form for editing the specified Branch.
     *
     * @param  int $id
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit($id)
    {
        $branch = $this->branchRepository->find($id);
        $banks = Bank::get()->pluck('name','id');

        if (empty($branch)) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }
        $bank_accounts = $branch->accounts()->get();
        $bank_contacts = $branch->contacts()->get();
        $bank_references = $branch->references()->get();
        $bank_pvs = $branch->pvs()->get();

        $accounts = array();
        $references = array();
        $pvs = array();
        $contacts = array();
        foreach ($bank_accounts as $account){
            array_push($accounts, $account->account_number);
        }

        foreach ($bank_references as $reference){
            array_push($references, $reference->code);
        }

        foreach ($bank_pvs as $pv){
            array_push($pvs, $pv->code);
        }

        foreach ($bank_contacts as $contact){
            array_push($contacts, $contact->email);
        }


        $the_references = implode(',', $references);
        $the_pvs = implode(',', $pvs);
        $the_accounts = implode(',', $accounts);
        $the_contacts = implode(',', $contacts);

        return view(
            'admin.branches.edit',compact([
            'banks',
            'branch',
            'the_references',
            'the_pvs',
            'the_accounts',
            'the_contacts']));
    }

    /**
     * Update the specified Branch in storage.
     *
     * @param  int              $id
     * @param UpdateBranchRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateBranchRequest $request)
    {
        $input = $request->all();
        $relevant = $request->except(['reference','pv','account_number','contact']);
        $branch = $this->branchRepository->find($id);


        if (empty($branch)) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }

        $branch = $this->branchRepository->update($relevant, $id);

        if(array_key_exists('reference',  $input)){
            $branch->references()->delete();
            $references = explode(',', $input['reference']);
            foreach($references as $reference){
                $branch->references()->create(['code'=>$reference,'bank_id'=>$request->bank_id]);
            }

        }

        if(array_key_exists('pv',  $input)){
            $branch->pvs()->delete();
            $pvs = explode(',', $input['pv']);
            foreach($pvs as $pv){
                $branch->pvs()->create(['code'=>$pv,'bank_id'=>$request->bank_id]);
            }

        }


        if(array_key_exists('account_number',  $input)){
            $branch->accounts()->delete();
            $accounts = explode(',', $input['account_number']);
            foreach($accounts as $account){
                $branch->accounts()->create(['account_number'=>$account,'bank_id'=>$request->bank_id]);
            }

        }

        if(array_key_exists('contact',  $input)){
            $branch->contacts()->delete();
            $contacts = explode(',', $input['contact']);
            foreach($contacts as $contact){
                $branch->contacts()->create(['email'=>$contact,'bank_id'=>$request->bank_id]);
            }

        }

        Flash::success('Branch updated successfully.');

        return redirect(route('admin.branches.index'));
    }

    /**
     * Remove the specified Branch from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $branch = $this->branchRepository->find($id);

        if (empty($branch)) {
            Flash::error('Branch not found');

            return redirect(route('admin.branches.index'));
        }
        $branch->accounts()->delete();
        $branch->contacts()->delete();
        $this->branchRepository->delete($id);

        Flash::success('Branch deleted successfully.');

        return redirect(route('admin.branches.index'));
    }
}
