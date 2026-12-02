<?php

namespace App\Models\Admin;

use App\Models\User;
use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Class Transaction
 * @package App\Models\Admin
 * @version April 2, 2021, 3:29 pm UTC
 *
 * @property \App\Models\Admin\Payee $payee
 * @property Bank $bank
 * @property integer $payee_id
 * @property integer $bank_id
 * @property integer $cheque_no
 * @property number $amount
 * @property string $date
 */
class Transaction extends Model implements Auditable
{
      use \OwenIt\Auditing\Auditable;
 //   use SoftDeletes;


    public $table = 'transactions';


   // protected $dates = ['deleted_at'];





    public $fillable = [
        'payee_id',
        'transcode',
        'bank_id',
        'bank_account_id',
        'cheque_no',
        'amount',
        'date',
        'v_date',
        'user_id',
        'account_type_id',
        'branch_id',
        'narration',
        'account_sub_id',
        'pv_id',
        'is_online',
        'isEstate'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'payee_id' => 'integer',
        'bank_id' => 'integer',
        'date' => 'date'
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
    public function payee()
    {
        return $this->belongsTo(\App\Models\Admin\Payee::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     **/
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
    public function bank_account(){
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'id');
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function branch(){
        return $this->belongsTo(Branch::class);
    }

    public function account_type(){
        return $this->belongsTo(AccountType::class);
    }

    public function account_sub(){
        return $this->belongsTo(AccountSub::class);
    }

   public function getNarrationAttribute($value){
        $exploded = explode(' ',$value);
//    return $exploded;
    $result_string = array();
    foreach ($exploded as $item){
        $lower = strtolower($item);
        $result = ucfirst($lower);
        array_push($result_string, $result);
    }

    return implode(' ', $result_string);

   }

 // public function getAmountAttribute($value){
 //  return number_format($value,2);
//}
}
