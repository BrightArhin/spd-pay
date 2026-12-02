<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\SignaturesDataTable;
use App\Http\Requests\Admin;
use App\Http\Requests\Admin\CreateSignaturesRequest;
use App\Http\Requests\Admin\UpdateSignaturesRequest;
use App\Jobs\StoreSignature;
use App\Models\Admin\Signatures;
use App\Repositories\Admin\SignaturesRepository;
use Flash;
use App\Http\Controllers\AppBaseController;
use Illuminate\Support\Facades\Storage;
use Response;

class SignaturesController extends AppBaseController
{
    /** @var  SignaturesRepository */
    private $signaturesRepository;

    public function __construct(SignaturesRepository $signaturesRepo)
    {
        $this->signaturesRepository = $signaturesRepo;
    }

    /**
     * Display a listing of the Signatures.
     *
     * @param SignaturesDataTable $signaturesDataTable
     * @return Response
     */
    public function index(SignaturesDataTable $signaturesDataTable)
    {
        return $signaturesDataTable->render('admin.signatures.index');
    }

    /**
     * Show the form for creating a new Signatures.
     *
     * @return Response
     */
    public function create()
    {
        return view('admin.signatures.create');
    }

    /**
     * Store a newly created Signatures in storage.
     *
     * @param CreateSignaturesRequest $request
     *
     * @return Response
     */
    public function store(CreateSignaturesRequest $request)
    {
        $input = $request->all();

        if($input['designation'] == "ddf"){
            $signature = Signatures::whereId(1)->first();
            if($signature == null){
                $uploading_signature = Signatures::create(['id'=>1, 'signature_for'=>'DEP. DIRECTOR FINANCE']);
                $this->storeFile($uploading_signature);
//                StoreSignature::dispatch($uploading_signature);
            }else{
                $signature->delete();
                $uploading_signature = Signatures::create(['id'=>1, 'signature_for'=>'DEP. DIRECTOR FINANCE']);
                $this->storeFile($uploading_signature);
//                StoreSignature::dispatch($uploading_signature);
            }
        }else{
            $signature = Signatures::whereId(2)->first();
            if($signature == null){
                $uploading_signature = Signatures::create(['id'=>2, 'signature_for'=>'CHIEF CASHIER']);
                $this->storeFile($uploading_signature);
//                StoreSignature::dispatch($uploading_signature);
            }else{
                $signature->delete();
                $uploading_signature = Signatures::create(['id'=>2, 'signature_for'=>'DEP. DIRECTOR FINANCE']);
                $this->storeFile($uploading_signature);
//                StoreSignature::dispatch($uploading_signature);
            }
        }

        Flash::success('Signatures saved successfully.');

        return redirect(route('admin.signatures.index'));
    }

    /**
     * Display the specified Signatures.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            Flash::error('Signatures not found');

            return redirect(route('admin.signatures.index'));
        }

        return view('admin.signatures.show')->with('signatures', $signatures);
    }

    /**
     * Show the form for editing the specified Signatures.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            Flash::error('Signatures not found');

            return redirect(route('admin.signatures.index'));
        }

        return view('admin.signatures.edit')->with('signatures', $signatures);
    }

    /**
     * Update the specified Signatures in storage.
     *
     * @param  int              $id
     * @param UpdateSignaturesRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateSignaturesRequest $request)
    {
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            Flash::error('Signatures not found');

            return redirect(route('admin.signatures.index'));
        }

        $signatures = $this->signaturesRepository->update($request->except('file'), $id);
        if(array_key_exists('file',$request->all())){
            $this->storeFile($signatures);
        }
        Flash::success('Signatures updated successfully.');

        return redirect(route('admin.signatures.index'));
    }

    /**
     * Remove the specified Signatures from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $signatures = $this->signaturesRepository->find($id);

        if (empty($signatures)) {
            Flash::error('Signatures not found');

            return redirect(route('admin.signatures.index'));
        }

        $this->signaturesRepository->delete($id);

        Flash::success('Signatures deleted successfully.');

        return redirect(route('admin.signatures.index'));
    }

    public function storeFile($signature){

        if (\request()->hasFile('file')) {
            $fileName = \request()->file->hashName();
            $file = Signatures::whereId($signature->id)->first();
            if ($file->file_path != null) {
                Storage::delete('/public/uploads/' . $file->file_path);
            }
            $file['file_path'] = $fileName;
            $file->save();
            \request()->file->store('uploads', 'public');
        }
        return 'No file was uploaded';
    }
}
