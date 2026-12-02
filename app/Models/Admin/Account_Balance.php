<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class Account_Balance
 * @package App\Models\Admin
 * @version October 7, 2021, 8:26 am UTC
 *
 * @property BankAccount $bankAccount
 * @property integer $bank_account_id
 * @property integer $prev_balance
 * @property string $trans_type
 * @property number $amount
 * @property number $current_balance
 */
class Account_Balance extends Model
{


    public $table = 'account_balances';




    public $fillable = [
        'bank_account',
        'bank',
        'branch',
        'description',
        'prev_balance',
        'trans_type',
        'amount',
        'current_balance',
        'financial_year'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'bank_account' => 'integer',
        'bank' => 'integer',
        'branch' => 'integer',
        'prev_balance' => 'decimal:2',
        'trans_type' => 'string',
        'amount' => 'decimal:2',
        'current_balance' => 'decimal:2'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
//        'bank_account_id' => 'required'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function bank_account()
    {
        return $this->belongsTo(BankAccount::class,'bank_account','id');
    }

    public function banking()
    {
        return $this->belongsTo(Bank::class, 'bank','id');
    }

    public function branch(){
        return $this->belongsTo(Branch::class,'branch','id');
    }
}
