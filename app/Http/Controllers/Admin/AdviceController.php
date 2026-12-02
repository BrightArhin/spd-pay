<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\AdviceDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateAdviceRequest;
use App\Http\Requests\Admin\UpdateAdviceRequest;
use App\Models\Admin\Branch;
use App\Repositories\Admin\AdviceRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Support\Facades\DB;
use Response;

class AdviceController extends AppBaseController
{
    /** @var  AdviceRepository */
    private $adviceRepository;

    public function __construct(AdviceRepository $adviceRepo)
    {
        $this->adviceRepository = $adviceRepo;
    }

    /**
     * Display a listing of the Advice.
     *
     * @param AdviceDataTable $adviceDataTable
     * @return Response
     */
    public function index(AdviceDataTable $adviceDataTable)
    {
        return $adviceDataTable->render('admin.advice.index');
    }

    /**
     * Show the form for creating a new Advice.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.advice.create');
    }

    /**
     * Store a newly created Advice in storage.
     *
     * @param CreateAdviceRequest $request
     *
     * @return Response
     */
    public function store(CreateAdviceRequest $request)
    {
        $input = $request->all();

        $advice = $this->adviceRepository->create($input);

        Flash::success('Advice saved successfully.');

        return redirect(route('admin.advice.index'));
    }

    /**
     * Display the specified Advice.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $advice = $this->adviceRepository->find($id);
        $advice_id = $advice->id;
        $branch = Branch::find($advice->branch_id);
        $branch_name = $branch->name;
        $result_records = array();
        $advice_records = DB::table('transactions')
            ->join('payees', 'transactions.payee_id', '=', 'payees.id')
            ->join('banks', 'transactions.bank_id', '=', 'banks.id')
            ->join('bank_accounts', 'transactions.bank_account_id', '=', 'bank_accounts.id')
            ->select(
                'payees.name as payee_name',
                'payees.phone_number as phone_number',
                'payees.phone_number_2',
                'payees.phone_number_3',
                'banks.name as bank_name',
                'transactions.id',
                'transactions.cheque_no',
                'transactions.amount',
                'transactions.date',
                'transactions.status',
		'transactions.ad_ref',
                'transactions.transcode as transcode',
                'bank_accounts.account_number'
            )
            ->whereBetween('date', [$advice->from_date, $advice->to_date] )
//            ->where('bank_id',$bank_id)
            ->where('bank_account_id', $advice->bank_account_id)
	  // ->where('transactions.ad_ref',$advice->reference)
	    ->orderBy('transactions.cheque_no', 'asc')
            ->get();
       foreach($advice_records as $record){
	if($record->ad_ref == null || $record->ad_ref == $advice->reference){
           array_push($result_records, $record);   
	 }
       }
        
        if (empty($advice)) {
            Flash::error('Advice not found');

            return redirect(route('admin.advice.index'));
        }

        return view('admin.advice.show',compact(['advice','result_records', 'advice_id','branch_name']));
    }

    /**
     * Show the form for editing the specified Advice.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $advice = $this->adviceRepository->find($id);

        if (empty($advice)) {
            Flash::error('Advice not found');

            return redirect(route('admin.advice.index'));
        }

        return view('admin.advice.edit')->with('advice', $advice);
    }

    /**
     * Update the specified Advice in storage.
     *
     * @param  int              $id
     * @param UpdateAdviceRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateAdviceRequest $request)
    {
        $advice = $this->adviceRepository->find($id);

        if (empty($advice)) {
            Flash::error('Advice not found');

            return redirect(route('admin.advice.index'));
        }

        $advice = $this->adviceRepository->update($request->all(), $id);

        Flash::success('Advice updated successfully.');

        return redirect(route('admin.advice.index'));
    }

    /**
     * Remove the specified Advice from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $advice = $this->adviceRepository->find($id);

        if (empty($advice)) {
            Flash::error('Advice not found');

            return redirect(route('admin.advice.index'));
        }

        $this->adviceRepository->delete($id);

        Flash::success('Advice deleted successfully.');

        return redirect(route('admin.advice.index'));
    }
}
