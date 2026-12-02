<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\ReferencesDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateReferencesRequest;
use App\Http\Requests\Admin\UpdateReferencesRequest;
use App\Repositories\Admin\ReferencesRepository;
use App\Http\Controllers\Admin\Concerns\ManagedInBankSetup;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Response;

class ReferencesController extends AppBaseController
{
    use ManagedInBankSetup;

    /** @var  ReferencesRepository */
    private $referencesRepository;

    public function __construct(ReferencesRepository $referencesRepo)
    {
        $this->referencesRepository = $referencesRepo;
    }

    /**
     * Display a listing of the References.
     *
     * @param ReferencesDataTable $referencesDataTable
     * @return Response
     */
    public function index(ReferencesDataTable $referencesDataTable)
    {
        return $referencesDataTable->render('admin.references.index');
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
     * Display the specified References.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $references = $this->referencesRepository->find($id);

        if (empty($references)) {
            Flash::error('References not found');

            return redirect(route('admin.references.index'));
        }

        return view('admin.references.show')->with('references', $references);
    }

    public function edit($id)
    {
        return $this->toBankSetup('references', $id);
    }

    public function update($id, Request $request)
    {
        return $this->toBankSetup('references', $id);
    }

    /**
     * Remove the specified References from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $references = $this->referencesRepository->find($id);

        if (empty($references)) {
            Flash::error('References not found');

            return redirect(route('admin.references.index'));
        }

        $this->referencesRepository->delete($id);

        Flash::success('References deleted successfully.');

        return redirect(route('admin.references.index'));
    }
}
