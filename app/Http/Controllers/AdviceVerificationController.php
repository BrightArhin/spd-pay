<?php

namespace App\Http\Controllers;

use App\Models\Admin\Advice;
use App\Models\Admin\Receipt;
use App\Services\AdviceDocument;
use App\Services\AdviceSigner;
use App\Services\ReceiptSlip;
use Illuminate\Http\Request;

/**
 * Public page where anyone holding an SPD bank advice or receipt confirms it is genuine: by its verification
 * code (printed with a QR code) and, for advices, optionally by uploading the PDF they received.
 */
class AdviceVerificationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('code')) {
            $code = AdviceDocument::normaliseCode($request->query('code'));
            if ($code) {
                return redirect()->route('advice.verify.show', $code);
            }

            return view('verify.index', ['error' => 'That code is not the right length. It has 8 letters and numbers, for example K7QM-3XPA.', 'entered' => $request->query('code')]);
        }

        return view('verify.index');
    }

    public function show(string $code)
    {
        $data = $this->result($code);
        if (!$data['advice'] && ($receipt = $this->receipt($code))) {
            return view('verify.receipt', $receipt);
        }

        return view('verify.show', $data);
    }

    public function checkFile(Request $request, string $code)
    {
        if ($this->receipt($code)) {
            return redirect()->route('advice.verify.show', $code);
        }
        $request->validate(['file' => 'required|file|max:10240|mimes:pdf'], [
            'file.required' => 'Choose the PDF file you received.',
            'file.mimes' => 'The file must be a PDF.',
            'file.max' => 'The file is too large.',
        ]);

        $data = $this->result($code);
        if ($data['advice']) {
            $hash = hash_file('sha256', $request->file('file')->getRealPath());
            $match = $data['advice']->sends->firstWhere('document_hash', $hash);
            $data['fileCheck'] = $match
                ? ['ok' => true, 'text' => 'This file is exactly the one SPD sent on ' . $match->created_at->format('j F Y \a\t H:i') . '. It has not been changed.']
                : ['ok' => false, 'text' => 'This file does not match any copy SPD sent for this advice. It may have been changed. Do not act on it, and contact the SPD Cash Office.'];
        }

        return view('verify.show', $data);
    }

    private function receipt(string $code): ?array
    {
        $normalised = AdviceDocument::normaliseCode($code);
        $receipt = $normalised
            ? Receipt::with(['receipt_code', 'issuer'])->where('verification_code', $normalised)->first()
            : null;
        if (!$receipt) {
            return null;
        }
        $pesewas = ReceiptSlip::pesewas($receipt);

        return [
            'receipt' => $receipt,
            'code' => $receipt->verification_code,
            'amount' => number_format($pesewas / 100, 2),
            'words' => AdviceDocument::amountInWords($pesewas),
        ];
    }

    private function result(string $code): array
    {
        $normalised = AdviceDocument::normaliseCode($code);
        $advice = $normalised
            ? Advice::with(['bank', 'branch', 'bank_account', 'sends'])->where('verification_code', $normalised)->first()
            : null;

        if (!$advice) {
            return ['advice' => null, 'code' => $normalised ?: $code];
        }

        $records = AdviceDocument::records($advice);

        return [
            'advice' => $advice,
            'code' => $advice->verification_code,
            'records' => $records,
            'summary' => AdviceDocument::summary($advice, $records),
            'approved' => AdviceDocument::isApproved($advice),
            'cashier' => AdviceDocument::signer($advice, AdviceSigner::CHIEF_CASHIER),
            'finance' => AdviceDocument::signer($advice, AdviceSigner::FINANCE),
        ];
    }
}
