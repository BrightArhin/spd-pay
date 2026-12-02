<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class ReceiptIncrement
 * @package App\Models\Admin
 * @version November 6, 2021, 3:18 pm UTC
 *
 * @property integer $last_increment
 */
class ReceiptIncrement extends Model
{


    public $table = 'receipt_increments';
    



    public $fillable = [
        'last_increment'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'last_increment' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        
    ];

    
}
