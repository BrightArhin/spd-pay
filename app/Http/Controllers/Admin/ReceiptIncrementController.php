<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ReceiptIncrementDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateReceiptIncrementRequest;
use App\Http\Requests\Admin\UpdateReceiptIncrementRequest;
use App\Repositories\Admin\ReceiptIncrementRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Response;
use  Illuminate\Support\Facades\Request;

class ReceiptIncrementController extends AppBaseController
{
    /** @var  ReceiptIncrementRepository */
    private $receiptIncrementRepository;

    public function __construct(ReceiptIncrementRepository $receiptIncrementRepo)
    {
        $this->receiptIncrementRepository = $receiptIncrementRepo;
    }

    /**
     * Display a listing of the ReceiptIncrement.
     *
     * @param ReceiptIncrementDataTable $receiptIncrementDataTable
     * @return Response
     */
    public function index(ReceiptIncrementDataTable $receiptIncrementDataTable)
    {
        return $receiptIncrementDataTable->render('admin.receipt_increments.index');
    }

    /**
     * Show the form for creating a new ReceiptIncrement.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.receipt_increments.create');
    }

    /**
     * Store a newly created ReceiptIncrement in storage.
     *
     * @param CreateReceiptIncrementRequest $request
     *
     * @return Response
     */
    public function store(CreateReceiptIncrementRequest $request)
    {
        $input = $request->all();

        $receiptIncrement = $this->receiptIncrementRepository->create($input);

        Flash::success('Receipt Increment saved successfully.');

        return redirect(route('admin.receiptIncrements.index'));
    }

    /**
     * Display the specified ReceiptIncrement.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $receiptIncrement = $this->receiptIncrementRepository->find($id);

        if (empty($receiptIncrement)) {
            Flash::error('Receipt Increment not found');

            return redirect(route('admin.receiptIncrements.index'));
        }

        return view('admin.receipt_increments.show')->with('receiptIncrement', $receiptIncrement);
    }

    /**
     * Show the form for editing the specified ReceiptIncrement.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $receiptIncrement = $this->receiptIncrementRepository->find($id);

        if (empty($receiptIncrement)) {
            Flash::error('Receipt Increment not found');

            return redirect(route('admin.receiptIncrements.index'));
        }

        return view('admin.receipt_increments.edit')->with('receiptIncrement', $receiptIncrement);
    }

    /**
     * Update the specified ReceiptIncrement in storage.
     *
     * @param  int              $id
     * @param UpdateReceiptIncrementRequest $request
     *
     * @return Response
     */
    public function update($id,UpdateReceiptIncrementRequest $request)
    {
        $receiptIncrement = $this->receiptIncrementRepository->find($id);

        if (empty($receiptIncrement)) {
            Flash::error('Receipt Increment not found');

            return redirect(route('admin.receiptIncrements.index'));
        }

        $receiptIncrement = $this->receiptIncrementRepository->update($request->all(), $id);

        Flash::success('Receipt Increment updated successfully.');

        return redirect(route('admin.receiptIncrements.index'));
    }

    /**
     * Remove the specified ReceiptIncrement from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $receiptIncrement = $this->receiptIncrementRepository->find($id);

        if (empty($receiptIncrement)) {
            Flash::error('Receipt Increment not found');

            return redirect(route('admin.receiptIncrements.index'));
        }

        $this->receiptIncrementRepository->delete($id);

        Flash::success('Receipt Increment deleted successfully.');

        return redirect(route('admin.receiptIncrements.index'));
    }
}
