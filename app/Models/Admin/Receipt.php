<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class Receipt
 * @package App\Models\Admin
 * @version October 24, 2021, 10:40 am UTC
 *
 * @property \App\Models\Admin\ReceiptCode $receiptCode
 * @property integer $account_code_id
 * @property string $payment_mode
 * @property integer $cheque_no
 */
class Receipt extends Model
{


    public $table = 'receipts';




    public $fillable = [
        'account_code_id',
        'payment_mode',
        'cheque_no',
        'receipt_number',
        'account_balance_id',
        'bank',
        'bank_account',
        'branch',
        'payment_mode',
        'last_increment',
        'payee',
        'amount',
        'amount_in_words',
        'cheque_date'

    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'account_code_id' => 'integer',
        'payment_mode' => 'string',
        'cheque_no' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function receipt_code()
    {
        return $this->belongsTo(ReceiptCodes::class,'account_code_id','id');
    }

    public function banks()
    {
        return $this->belongsTo(Bank::class,'bank','id');
    }

    public function branches(){
        return $this->belongsTo(Branch::class,'branch','id');
    }

    public function bank_accounts(){
        return $this->belongsTo(BankAccount::class,'bank_account','id');
    }

    public function issuer()
    {
        return $this->belongsTo(\App\Models\User::class, 'issued_by');
    }
}
