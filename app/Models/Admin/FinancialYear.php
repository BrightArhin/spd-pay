<?php

namespace App\Models\Admin;

use Eloquent as Model;
use OwenIt\Auditing\Contracts\Auditable;


/**
 * Class FinancialYear
 * @package App\Models\Admin
 * @version June 14, 2021, 7:23 am UTC
 *
 * @property integer $start
 * @property integer $end
 */
class FinancialYear extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;
    public $table = 'financial_years';
    



    public $fillable = [
        'start',
        'end'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'start' => 'integer',
        'end' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        
    ];

    
}
