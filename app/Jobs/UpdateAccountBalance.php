<?php

namespace App\Jobs;

use App\Models\Admin\Account_Balance;
use App\Models\Admin\BankAccount;
use App\Models\Admin\FinancialYear;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class UpdateAccountBalance implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $advicePayees;
    protected $reference;
    public function __construct($advicePayees,$reference)
    {
        $this->advicePayees = $advicePayees;
        $this->reference = $reference;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $total = 0;
        $fin_year = FinancialYear::latest()->first();
        foreach ($this->advicePayees as $transaction){
            $total += $transaction['amount'];
        }
        $account = BankAccount::where('account_number', $this->advicePayees[0]['account_number'])->first();
        $new_account_balance = new Account_Balance();
        $account_balance = Account_Balance::where('bank_account',$account->id)->latest()->first();
        if($account_balance ){
            $new_account_balance->financial_year = $fin_year->end;
            $new_account_balance->bank = $account_balance->bank;
            $new_account_balance->branch = $account_balance->branch;
            $new_account_balance->bank_account = $account_balance->bank_account;
            $new_account_balance->prev_balance = $account_balance->current_balance;
            $new_account_balance->amount = $total;
            $new_account_balance->description = 'ADVICE '. $this->reference .' TOTAL AMOUNT';
            $new_account_balance->current_balance = $account_balance->current_balance - $total;
            $new_account_balance->trans_type = 'ADVICE_PAYMENTS';
            $new_account_balance->save();
        }
        else{
            $new_account_balance->financial_year = $fin_year->end;
            $new_account_balance->bank = $account->bank->id;
            $new_account_balance->branch = $account->branch->id;
            $new_account_balance->bank_account = $account->id;
            $new_account_balance->prev_balance = 0;
            $new_account_balance->amount = $total;
            $new_account_balance->description = 'ADVICE '. $this->reference .' TOTAL AMOUNT';
            $new_account_balance->current_balance = $account_balance->current_balance - $total;
            $new_account_balance->trans_type = 'ADVICE_PAYMENTS';
            $new_account_balance->save();
        }

    }
}
