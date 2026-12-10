<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ChequeRecievalDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateChequeRecievalRequest;
use App\Http\Requests\Admin\UpdateChequeRecievalRequest;
use App\Jobs\SendSMS;
use App\Jobs\StoreFile;
use App\Models\Admin\ChequeRecieval;
use App\Models\Admin\Transaction;
use App\Repositories\Admin\ChequeRecievalRepository;
use Laracasts\Flash\Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Response;
use Carbon\Carbon;

class
ChequeRecievalController extends AppBaseController
{
    /** @var  ChequeRecievalRepository */
    private $chequeRecievalRepository;

    public function __construct(ChequeRecievalRepository $chequeRecievalRepo)
    {
        $this->chequeRecievalRepository = $chequeRecievalRepo;
    }

    /**
     * Display a listing of the ChequeRecieval.
     *
     * @param ChequeRecievalDataTable $chequeRecievalDataTable
     * @return Response
     */
    public function index(ChequeRecievalDataTable $chequeRecievalDataTable)
    {
        return $chequeRecievalDataTable->render('admin.cheque_recievals.index');
    }

    /**
     * Show the form for creating a new ChequeRecieval.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.cheque_recievals.create');
    }

    /**
     * Store a newly created ChequeRecieval in storage.
     *
     * @param CreateChequeRecievalRequest $request
     *
     * @return Response
     */
    public function store(CreateChequeRecievalRequest $request)
    {
        global $transaction;
        $input = $request->all();

        if( session()->has('refcode_duplicate')){
            session()->forget('refcode_duplicate');
        }
        if(array_key_exists('question', $input)){
            if($input['question']==='on'){
                try{
                    $transaction = Transaction::where('transcode',$input['transcode'])->first();
                    $chequeRecieval = $this->chequeRecievalRepository->create([
                        'recipient_name'=>$transaction->payee->name,
                        'phone_number'=>$transaction->payee->phone_number,
                        'date_received'=> Carbon::now()->isoFormat('YYYY-MM-DD'),
                        'receipt_number'=>(array_key_exists('receipt_number', $input) && $input['receipt_number'] != null) ? $input['receipt_number'] : "",
                        'transcode'=>$input['transcode'],
                    ]);

                    $transaction->status = 'COMPLETED';
                    $transaction->save();

                    if(array_key_exists('file', $input)){
                        StoreFile::dispatch($transaction);
                    }

                    $phone_numbers = array();
                    array_push($phone_numbers,$transaction->payee->phone_number);

                    if($transaction->payee->phone_number_2 != null){
                        array_push($phone_numbers,$transaction->payee->phone_number_2);
                    }
                    if($transaction->payee->phone_number_3 != null){
                        array_push($phone_numbers,$transaction->payee->phone_number_3);
                    }


                    $input["name"] = $transaction->payee->name;
                    $input["same"] = true;
                    $input['cheque_no'] = $transaction->cheque_no;
                    $input['amount'] = $transaction->amount;

                    SendSMS::dispatchAfterResponse($phone_numbers, $input);


                    Flash::success('Cheque Recieval saved successfully.');
                    return redirect(route('admin.chequeRecievals.index'));
                }catch(\Exception $exception){
                    if($exception instanceof QueryException){
                        $errorCode = $exception->errorInfo[1];
                        if($errorCode == 1062){
                            $refcode_duplicate = 'The cheque for the transaction has already been collected';
                            return redirect(route('admin.chequeRecievals.create'))->with('refcode_duplicate', $refcode_duplicate);
                        }else{
                            return $exception->getMessage();
                        }
                    }

                }

            }
        } else{

            try{
               // $client = new Client( $sid, $token );
                $chequeRecieval = $this->chequeRecievalRepository->create([
                    'recipient_name'=>$input['recipient_name'],
                    'phone_number'=>$input['phone_number'],
                    'date_received'=> Carbon::now()->isoFormat('YYYY-MM-DD'),
                    'receipt_number'=>(array_key_exists('receipt_number', $input) && $input['receipt_number'] != null) ?$input['receipt_number'] : "",
                    'transcode'=>$input['transcode'],
                ]);
                $transaction = Transaction::where('transcode',$chequeRecieval->transcode)->first();
                $transaction->status = 'COMPLETED';

                $transaction->save();

                if(array_key_exists('file', $input)){
                    StoreFile::dispatch($transaction);
//                    $this->storeFile($transaction);
                }
                $phone_numbers = array();
                array_push($phone_numbers,$transaction->payee->phone_number);

                if($transaction->payee->phone_number_2 != null){
                    array_push($phone_numbers,$transaction->payee->phone_number_2);
                }
                if($transaction->payee->phone_number_3 != null){
                    array_push($phone_numbers,$transaction->payee->phone_number_3);
                }

                $input['cheque_no'] = $transaction->cheque_no;
                $input['not_same'] = true;
                $input['amount'] = $transaction->amount;
//                return $input;
                SendSMS::dispatch($phone_numbers, $input);
                Flash::success('Cheque Recieval saved successfully.');
                return redirect(route('admin.chequeRecievals.index'));
            }catch (QueryException $exception){
                $errorCode = $exception->errorInfo[1];
                if($errorCode == 1062){
                    $refcode_duplicate = 'The cheque for the transaction has already been collected';
                    return redirect(route('admin.chequeRecievals.create'))->with('refcode_duplicate', $refcode_duplicate);
                }else{
                    return $exception->getMessage();
                }
            }
        }

    }

//    public function storeFile($transaction){
//
//        if (\request()->hasFile('file')) {
//            $fileName = \request()->file->hashName();
//            $file = Transaction::findOrFail($transaction->id);
//            if ($file->file_path != null) {
//                Storage::delete('/public/uploads/' . $file->file_path);
//            }
//            $file['file_path'] = $fileName;
//            $file->save();
//            \request()->file->store('uploads', 'public');
//        }
//        return 'No file was uploaded';
//    }

    /**
     * Display the specified ChequeRecieval.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            Flash::error('Cheque Recieval not found');

            return redirect(route('admin.chequeRecievals.index'));
        }

        return view('admin.cheque_recievals.show')->with('chequeRecieval', $chequeRecieval);
    }

    /**
     * Show the form for editing the specified ChequeRecieval.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            Flash::error('Cheque Recieval not found');

            return redirect(route('admin.chequeRecievals.index'));
        }

        return view('admin.cheque_recievals.edit')->with('chequeRecieval', $chequeRecieval);
    }

    /**
     * Update the specified ChequeRecieval in storage.
     *
     * @param  int              $id
     * @param UpdateChequeRecievalRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateChequeRecievalRequest $request)
    {
	$input = $request->all();
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            Flash::error('Cheque Recieval not found');

            return redirect(route('admin.chequeRecievals.index'));
        }

        $chequeRecieval = $this->chequeRecievalRepository->update($request->all(), $id);

        Flash::success('Cheque Recieval updated successfully.');

        if(array_key_exists('file', $input)){
            $transaction = Transaction::where('transcode',$chequeRecieval->transcode)->first();
            StoreFile::dispatchAfterResponse($transaction);
        }


        return redirect(route('admin.chequeRecievals.index'));
    }

    /**
     * Remove the specified ChequeRecieval from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $chequeRecieval = $this->chequeRecievalRepository->find($id);

        if (empty($chequeRecieval)) {
            Flash::error('Cheque Recieval not found');

            return redirect(route('admin.chequeRecievals.index'));
        }

        $this->chequeRecievalRepository->delete($id);

        Flash::success('Cheque Recieval deleted successfully.');

        return redirect(route('admin.chequeRecievals.index'));
    }


    public function getTransaction(Request $request){
        $transaction = DB::table('transactions')
            ->join('payees', 'transactions.payee_id', '=', 'payees.id')
            ->select('payees.name as payee_name' , 'payees.phone_number as phone_number','transactions.amount')
            ->where('transcode',$request->refcode)
            ->first();

        return response()->json(['success'=>$transaction]);
    }


}
