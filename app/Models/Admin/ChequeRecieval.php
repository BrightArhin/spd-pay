<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Class ChequeRecieval
 * @package App\Models\Admin
 * @version April 7, 2021, 7:28 am UTC
 *
 * @property \App\Models\Admin\Transaction $transaction
 * @property string $recipient_name
 * @property integer $phone_number
 * @property integer $receipt_number
 * @property string $date_received
 */

class ChequeRecieval extends Model implements Auditable
{
 //   use SoftDeletes;

    use \OwenIt\Auditing\Auditable;
    public $table = 'cheque_recievals';


   // protected $dates = ['deleted_at'];



    public $fillable = [
        'transcode',
        'recipient_name',
        'phone_number',
        'receipt_number',
        'file_path'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'recipient_name' => 'string',
        'phone_number' => 'integer',
        'receipt_number' => 'string',
        'transcode' => 'string',

    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     **/
    public function transaction()
    {
        return $this->hasOne(\App\Models\Admin\Transaction::class);
    }
}
