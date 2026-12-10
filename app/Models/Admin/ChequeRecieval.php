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
        'date_received',
        'file_path'
    ];

    /** The column's old default: the day the table was created, given to every collection by mistake. */
    public const OLD_DEFAULT_DATE = '2021-07-22';

    /**
     * Collections saved with the old default get the day they were recorded, which is the day the
     * cheque was collected. A collection genuinely recorded on 22 July 2021 is left alone.
     * Returns how many were corrected; safe to run again.
     */
    public static function repairDefaultDates(): int
    {
        return \Illuminate\Support\Facades\DB::table('cheque_recievals')
            ->where('date_received', self::OLD_DEFAULT_DATE)
            ->whereNotNull('created_at')
            ->whereRaw('DATE(created_at) <> ?', [self::OLD_DEFAULT_DATE])
            ->update(['date_received' => \Illuminate\Support\Facades\DB::raw('DATE(created_at)')]);
    }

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
