<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Class Payee
 * @package App\Models\Admin
 * @version April 5, 2021, 8:52 am UTC
 *
 * @property \Illuminate\Database\Eloquent\Collection $transactions
 * @property string $name
 * @property integer $phone_number
 * @property string $type
 */
class Payee extends Model implements Auditable
{
   // use SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public $table = 'payees';


   // protected $dates = ['deleted_at'];



    public $fillable = [
        'name',
        'phone_number',
        'phone_number_2',
        'phone_number_3',
        'type'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'name' => 'string',
        'phone_number' => 'integer',
        'type' => 'string'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        'name'=>'required'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     **/
    public function transactions()
    {
        return $this->hasMany(\App\Models\Admin\Transaction::class);
    }

    public function getNameAttribute($value){
        $exploded = explode(' ',$value);
        $result_string = array();
        foreach ($exploded as $item){
            $lower = strtolower($item);
            $result = ucfirst($lower);
            array_push($result_string, $result);
        }

        return implode(' ', $result_string);
    }

}
