<?php

namespace App\Http\Controllers\Admin;

use App\DataTables\Admin\PayeeDataTable;
use App\Http\Requests\Admin;
use App\Jobs\SendSMS;
use App\Models\Admin\Payee;
use App\Repositories\Admin\PayeeRepository;
use App\Http\Controllers\AppBaseController;
use App\Support\PayeeMatcher;
use Illuminate\Http\Request;
use Laracasts\Flash\Flash;


class PayeeController extends AppBaseController
{
    public const TYPES = ['STAFF' => 'Staff', 'COMPANY' => 'Company', 'INDIVIDUAL' => 'Individual', 'ORGANIZATION' => 'Organization'];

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
     * Saves a payee from the Payees page. When similar payees already exist the form comes back
     * listing them, and saves only once the user confirms this is a different payee.
     */
    public function store(Request $request)
    {
        $input = $this->payeeInput($request);
        $similar = $request->boolean('confirm_similar') ? [] : PayeeMatcher::similar($input['name'], $this->phonesOf($input));
        if ($similar) {
            return redirect(route('admin.payees.create'))->withInput()->with('similar_payees', $similar);
        }

        $this->payeeRepository->create($input);
        Flash::success('Payee saved successfully.');
        SendSMS::dispatch($this->phonesOf($input), $input);

        return redirect(route('admin.payees.index'));
    }

    /** Existing payees that look like the one being entered (JSON, for the live warning). */
    public function similar(Request $request)
    {
        $phones = array_map(function ($key) use ($request) {
            return is_string($request->query($key)) ? $request->query($key) : '';
        }, ['phone_number', 'phone_number_2', 'phone_number_3']);
        $name = is_string($request->query('name')) ? mb_substr($request->query('name'), 0, 191) : '';
        $except = ctype_digit((string) $request->query('except')) ? (int) $request->query('except') : null;

        return response()->json(['matches' => PayeeMatcher::similar($name, $phones, $except)]);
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
    public function update($id, Request $request)
    {
        $payee = $this->payeeRepository->find($id);

        if (empty($payee)) {
            Flash::error('Payee not found');

            return redirect(route('admin.payees.index'));
        }

        $payee = $this->payeeRepository->update($this->payeeInput($request), $id);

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

    /**
     * Creates a payee from inside the transaction form (JSON). Similar payees are returned with
     * a 409 instead, so the user can pick one of them or confirm with confirm_similar=1.
     */
    public function storePayee(Request $request)
    {
        $input = $this->payeeInput($request);
        if (!$request->boolean('confirm_similar')) {
            $similar = PayeeMatcher::similar($input['name'], $this->phonesOf($input));
            if ($similar) {
                return response()->json([
                    'similar' => $similar,
                    'message' => 'Similar payees already exist. Use one of them, or confirm this is a different payee.',
                ], 409);
            }
        }

        $payee = $this->payeeRepository->create($input);
        SendSMS::dispatch($this->phonesOf($input), $input);

        return response()->json([
            'success' => 'Payee created successfully',
            'inserted_payee' => [
                'id' => $payee->id,
                'name' => $payee->name,
                'type' => $payee->type,
                'phones' => array_values(array_filter(array_map(function ($p) {
                    return PayeeMatcher::formatPhone(PayeeMatcher::normalisePhone($p));
                }, $this->phonesOf($input)))),
            ],
        ]);
    }

    /** Validated payee fields; phone numbers are stored as 9 digits (the SMS job adds +233). */
    private function payeeInput(Request $request): array
    {
        $phone = function ($attribute, $value, $fail) {
            if ($value !== null && $value !== '' && !PayeeMatcher::normalisePhone($value)) {
                $fail('Enter a valid phone number, e.g. 024 412 3456.');
            }
        };
        $data = $request->validate([
            'name' => 'required|string|max:191',
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'phone_number' => ['nullable', 'string', 'max:20', $phone],
            'phone_number_2' => ['nullable', 'string', 'max:20', $phone],
            'phone_number_3' => ['nullable', 'string', 'max:20', $phone],
        ], [], ['phone_number' => 'phone number', 'phone_number_2' => 'second phone number', 'phone_number_3' => 'third phone number']);

        $data['name'] = trim(preg_replace('/\s+/u', ' ', $data['name']));
        foreach (['phone_number', 'phone_number_2', 'phone_number_3'] as $key) {
            $data[$key] = PayeeMatcher::normalisePhone($data[$key] ?? null);
        }

        return $data;
    }

    private function phonesOf(array $input): array
    {
        return array_values(array_filter([$input['phone_number'] ?? null, $input['phone_number_2'] ?? null, $input['phone_number_3'] ?? null]));
    }
}