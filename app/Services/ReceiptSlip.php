<?php

namespace App\Services;

use App\Models\Admin\Receipt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Everything printed on a till (thermal) receipt, plus its verification code and print tracking. */
class ReceiptSlip
{
    public static function verificationCode(Receipt $receipt): string
    {
        if ($receipt->verification_code) {
            return $receipt->verification_code;
        }
        $code = AdviceDocument::newCode();

        // Saved without touching updated_at: it's an identifier, not an edit.
        DB::table('receipts')->where('id', $receipt->id)->whereNull('verification_code')->update(['verification_code' => $code]);
        $receipt->verification_code = DB::table('receipts')->where('id', $receipt->id)->value('verification_code');

        return $receipt->verification_code;
    }

    /** Counts one more print and returns the new total. */
    public static function markPrinted(Receipt $receipt): int
    {
        DB::table('receipts')->where('id', $receipt->id)->update([
            'print_count' => DB::raw('print_count + 1'),
            'last_printed_at' => now(),
        ]);

        return (int) DB::table('receipts')->where('id', $receipt->id)->value('print_count');
    }

    public static function pesewas(Receipt $receipt): int
    {
        return (int) round(((float) $receipt->amount) * 100);
    }

    public static function data(Receipt $receipt): array
    {
        $receipt->loadMissing(['receipt_code', 'banks', 'branches', 'bank_accounts', 'issuer.role']);
        $code = self::verificationCode($receipt);
        $pesewas = self::pesewas($receipt);
        $issuer = $receipt->issuer;
        $date = $receipt->receipt_date ?: $receipt->created_at;

        return [
            'receipt' => $receipt,
            'number' => $receipt->receipt_number,
            'date' => $date ? Carbon::parse($date)->format('d M Y') : '',
            'payee' => trim((string) $receipt->payee),
            'purpose' => trim((string) $receipt->narration),
            'codeLabel' => $receipt->receipt_code
                ? trim($receipt->receipt_code->account_code . ' ' . $receipt->receipt_code->name)
                : null,
            'paidBy' => $receipt->payment_mode === 'CHEQUE'
                ? 'Cheque' . ($receipt->cheque_no ? ' no. ' . $receipt->cheque_no : '')
                : 'Cash',
            'bank' => collect([optional($receipt->banks)->name, optional($receipt->branches)->name])->filter()->implode(', '),
            'account' => optional($receipt->bank_accounts)->account_number,
            'estate' => (int) $receipt->isEstate === 1,
            'amount' => number_format($pesewas / 100, 2),
            'words' => AdviceDocument::amountInWords($pesewas),
            'issuedBy' => $issuer ? trim($issuer->name) : null,
            'issuedRole' => $issuer && $issuer->role ? $issuer->role->name : null,
            'issuedAt' => $receipt->created_at ? $receipt->created_at->format('d M Y, H:i') : null,
            'printCount' => (int) $receipt->print_count,
            'code' => $code,
            'verifyUrl' => AdviceDocument::verifyUrl($code),
            'verifyHost' => preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')),
            'qr' => AdviceDocument::qr(AdviceDocument::verifyUrl($code), 4),
        ];
    }
}
