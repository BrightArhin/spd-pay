<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ReceiptCodesDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateReceiptCodesRequest;
use App\Http\Requests\Admin\UpdateReceiptCodesRequest;
use App\Repositories\Admin\ReceiptCodesRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;

class ReceiptCodesController extends AppBaseController
{
    /** @var  ReceiptCodesRepository */
    private $receiptCodesRepository;

    public function __construct(ReceiptCodesRepository $receiptCodesRepo)
    {
        $this->receiptCodesRepository = $receiptCodesRepo;
    }

    /**
     * Display a listing of the ReceiptCodes.
     *
     * @param ReceiptCodesDataTable $receiptCodesDataTable
     * @return Response
     */
    public function index(ReceiptCodesDataTable $receiptCodesDataTable)
    {
        return $receiptCodesDataTable->render('admin.receipt_codes.index');
    }

    /**
     * Show the form for creating a new ReceiptCodes.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.receipt_codes.create');
    }

    /**
     * Store a newly created ReceiptCodes in storage.
     *
     * @param CreateReceiptCodesRequest $request
     *
     * @return Response
     */
    public function store(CreateReceiptCodesRequest $request)
    {
        
         $input = $request->all();
       // return $input;
        $receiptCodes = $this->receiptCodesRepository->create($input);

        Flash::success('Receipt Codes saved successfully.');

        return redirect(route('admin.receiptCodes.index'));
    }

    /**
     * Display the specified ReceiptCodes.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $receiptCodes = $this->receiptCodesRepository->find($id);

        if (empty($receiptCodes)) {
            Flash::error('Receipt Codes not found');

            return redirect(route('admin.receiptCodes.index'));
        }

        return view('admin.receipt_codes.show')->with('receiptCodes', $receiptCodes);
    }

    /**
     * Show the form for editing the specified ReceiptCodes.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $receiptCodes = $this->receiptCodesRepository->find($id);

        if (empty($receiptCodes)) {
            Flash::error('Receipt Codes not found');

            return redirect(route('admin.receiptCodes.index'));
        }

        return view('admin.receipt_codes.edit')->with('receiptCodes', $receiptCodes);
    }

    /**
     * Update the specified ReceiptCodes in storage.
     *
     * @param  int              $id
     * @param UpdateReceiptCodesRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateReceiptCodesRequest $request)
    {
        $receiptCodes = $this->receiptCodesRepository->find($id);

        if (empty($receiptCodes)) {
            Flash::error('Receipt Codes not found');

            return redirect(route('admin.receiptCodes.index'));
        }

        $receiptCodes = $this->receiptCodesRepository->update($request->all(), $id);

        Flash::success('Receipt Codes updated successfully.');

        return redirect(route('admin.receiptCodes.index'));
    }

    /**
     * Remove the specified ReceiptCodes from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $receiptCodes = $this->receiptCodesRepository->find($id);

        if (empty($receiptCodes)) {
            Flash::error('Receipt Codes not found');

            return redirect(route('admin.receiptCodes.index'));
        }

        $this->receiptCodesRepository->delete($id);

        Flash::success('Receipt Codes deleted successfully.');

        return redirect(route('admin.receiptCodes.index'));
    }
}
