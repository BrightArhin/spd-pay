<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class ReceiptCodes
 * @package App\Models\Admin
 * @version October 24, 2021, 10:36 am UTC
 *
 * @property \Illuminate\Database\Eloquent\Collection $receipts
 * @property string $name
 * @property string $acount_code
 */
class ReceiptCodes extends Model
{


    public $table = 'receipt_codes';
    



    public $fillable = [
        'name',
        'account_code'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'name' => 'string',
        'acount_code' => 'string'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     **/
    public function receipts()
    {
        return $this->hasMany(\App\Models\Admin\Receipt::class);
    }
}
