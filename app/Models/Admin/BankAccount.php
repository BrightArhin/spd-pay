<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class BankAccount
 * @package App\Models\Admin
 * @version April 5, 2021, 8:45 am UTC
 *
 * @property Bank $bank
 * @property integer $bank_id
 * @property integer $account_number
 */
class BankAccount extends Model
{
   // use SoftDeletes;


    //public $table = 'bank_accounts';


    //protected $dates = ['deleted_at'];



    public $fillable = [
        'branch_id',
        'account_number',
        'prev_cheque_no',
        'current_cheque_no',
        'bank_id'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'bank_id' => 'integer',
        'cheque_no'=>'integer',
        'account_number'=>'string'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        'bank_id'=>'required',
        'account_number'=>'required|unique'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
    public function transactions(){
        return $this->hasMany(Transaction::class);
    }


    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
