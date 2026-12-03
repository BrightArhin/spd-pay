<?php

namespace App\Models\Admin;

use Eloquent as Model;
use OwenIt\Auditing\Contracts\Auditable;


/**
 * Class Advice
 * @package App\Models\Admin
 * @version May 16, 2021, 10:55 am UTC
 *
 * @property integer $bank_id
 * @property integer $bank_account_id
 * @property integer $branch_id
 * @property string $from_date
 * @property string $to_date
 * @property string $status
 * @property integer $cashier_sign_id
 * @property integer $director_sign_id
 */
class Advice extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;
    public $table = 'advices';




    public $fillable = [
        'advice_date',
        'reference',
        'bank_id',
        'bank_account_id',
        'branch_id',
        'from_date',
        'to_date',
        'status',
        'cashier_sign_id',
        'cc_signature',
        'cc_name',
        'director_sign_id',
        'dd_signature',
        'dd_name',
        'is_online'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'bank_id' => 'integer',
        'bank_account_id' => 'integer',
        'branch_id' => 'integer',
        'from_date' => 'date',
        'to_date' => 'date',
        'status' => 'string',
        'cashier_sign_id' => 'integer',
        'director_sign_id' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function bank_account(){
        return $this->belongsTo(BankAccount::class);
    }

    public function branch(){
        return $this->belongsTo(Branch::class);
    }

    public function sends()
    {
        return $this->hasMany(\App\Models\AdviceSend::class)->latest('id');
    }

}
