<?php

namespace App\Jobs;

use App\Models\Admin\Account_Balance;
use App\Models\Admin\Advice;
use App\Models\Admin\BankAccount;
use App\Models\Admin\FinancialYear;
use App\Services\AccountLedger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Debits a bank advice's total from its bank account (trans_type ADVICE_PAYMENTS).
 */
class UpdateAccountBalance implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Kept for backward compatibility with already-queued jobs; amounts are not taken from it. */
    protected $advicePayees;
    protected $reference;

    public function __construct($advicePayees, $reference)
    {
        $this->advicePayees = $advicePayees;
        $this->reference = $reference;
    }

    public function handle()
    {
        $advice = Advice::where('reference', $this->reference)->latest('id')->first();
        if (!$advice) {
            return;
        }

        $description = 'ADVICE ' . $this->reference . ' TOTAL AMOUNT';

        // Posting is idempotent: re-sending SMS alerts must not debit the account twice.
        $alreadyPosted = Account_Balance::where('bank_account', $advice->bank_account_id)
            ->where('trans_type', 'ADVICE_PAYMENTS')
            ->where('description', $description)
            ->exists();
        if ($alreadyPosted) {
            return;
        }

        // Same selection as the advice letter (AdviceAprrovalController::getSMSAdvice), totalled server-side.
        $total = DB::table('transactions')
            ->whereBetween('date', [$advice->from_date, $advice->to_date])
            ->where('bank_account_id', $advice->bank_account_id)
            ->where('advice_created_at', $advice->created_at)
            ->where('ad_ref', $advice->reference)
            ->where('status', '!=', 'CANCELLED')
            ->sum('amount');
        if ((float) $total <= 0) {
            return;
        }

        $account = BankAccount::find($advice->bank_account_id);

        AccountLedger::post([
            'bank_account' => (int) $advice->bank_account_id,
            'bank' => optional($account)->bank_id ?? $advice->bank_id,
            'branch' => optional($account)->branch_id ?? $advice->branch_id,
            'amount' => $total,
            'trans_type' => 'ADVICE_PAYMENTS',
            'description' => $description,
            'financial_year' => optional(FinancialYear::latest()->first())->end,
        ]);
    }
}
