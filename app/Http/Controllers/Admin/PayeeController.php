<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\PayeeDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreatePayeeRequest;
use App\Http\Requests\Admin\UpdatePayeeRequest;
use App\Jobs\SendSMS;
use App\Models\Admin\Payee;
use App\Repositories\Admin\PayeeRepository;
use App\Http\Controllers\AppBaseController;
use Illuminate\Database\QueryException;
use Twilio\Rest\Client;
use Laracasts\Flash\Flash;


class PayeeController extends AppBaseController
{
    /** @var  PayeeRepository */
    private $payeeRepository;

    public function __construct(PayeeRepository $payeeRepo)
    {
        $this->payeeRepository = $payeeRepo;
    }

    /**
     * Display a listing of the Payee.
     *
     * @param PayeeDataTable $payeeDataTable
     * @return Response
     */
    public function index(PayeeDataTable $payeeDataTable)
    {
        return $payeeDataTable->render('admin.payees.index');
    }

    /**
     * Show the form for creating a new Payee.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.payees.create');
    }

    /**
     * Store a newly created Payee in storage.
     *
     * @param CreatePayeeRequest $request
     *
     * @return Response
     */
    public function store(CreatePayeeRequest $request)
    {

        if( session()->has('duplicateerror')){
            session()->forget('duplicateerror');
        }
        $phone_numbers = array();



        $input = $request->all();
        array_push($phone_numbers,$input['phone_number']);
        if(array_key_exists('phone_number_2', $input)){
            array_push($phone_numbers,$input['phone_number_2']);
        }
        if(array_key_exists('phone_number_3', $input)){
            array_push($phone_numbers,$input['phone_number_3']);
        }

//        $phone_number = "+233".$input['phone_number'];
        try{
            $payee = $this->payeeRepository->create($input);
        }catch(QueryException $exception){
            $errorCode = $exception->errorInfo[1];
            if($errorCode == 1062){
                $duplicateerror = 'Phone Number already exist. Verify and try again';
                return redirect(route('admin.payees.create'))->with('duplicateerror',$duplicateerror);
            }
        }

        Flash::success('Payee saved successfully.');
        SendSMS::dispatch($phone_numbers, $input);

        return redirect(route('admin.payees.index'));

    }

    /**
     * Display the specified Payee.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            Flash::error('Payee not found');

            return redirect(route('admin.payees.index'));
        }

        return view('admin.payees.show')->with('payee', $payee);
    }

    /**
     * Show the form for editing the specified Payee.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            Flash::error('Payee not found');

            return redirect(route('admin.payees.index'));
        }

        return view('admin.payees.edit')->with('payee', $payee);
    }

    /**
     * Update the specified Payee in storage.
     *
     * @param  int              $id
     * @param UpdatePayeeRequest $request
     *
     * @return Response
     */
    public function update($id, UpdatePayeeRequest $request)
    {
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            Flash::error('Payee not found');

            return redirect(route('admin.payees.index'));
        }

        $payee = $this->payeeRepository->update($request->all(), $id);

        Flash::success('Payee updated successfully.');

        return redirect(route('admin.payees.index'));
    }

    /**
     * Remove the specified Payee from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            Flash::error('Payee not found');

            return redirect(route('admin.payees.index'));
        }

        $payee->forceDelete($id);

        Flash::success('Payee deleted successfully.');

        return redirect(route('admin.payees.index'));
    }

    public function storePayee(CreatePayeeRequest $request){
        $input = $request->all();


        if( session()->has('duplicateerror')){
            session()->forget('duplicateerror');
        }

        $phone_numbers = array();
        $input = $request->all();
        array_push($phone_numbers,$input['phone_number']);
        if(array_key_exists('phone_number_2', $input)){
            array_push($phone_numbers,$input['phone_number_2']);
        }
        if(array_key_exists('phone_number_3', $input)){
            array_push($phone_numbers,$input['phone_number_3']);
        }
        try{
            $inserted_payee = $this->payeeRepository->create($input);
            Flash::success('Payee saved successfully.');

            SendSMS::dispatch($phone_numbers, $input);


            return response()->json(['success'=>'Payee created successfully', 'inserted_payee'=>$inserted_payee]);
        }catch(QueryException $exception){
            $errorCode = $exception->errorInfo[1];
            if($errorCode == 1062){
                $duplicateerror = 'Phone Number already exist. Verify and try again';
                return response()->json(['error'=>$duplicateerror]);

            }else{
                return response()->json(['error'=>"Error sending SMS"]);
            }
        }



    }
}
