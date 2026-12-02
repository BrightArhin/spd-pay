<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class AccountType
 * @package App\Models\Admin
 * @version May 26, 2021, 10:52 am UTC
 *
 * @property string $name
 */
class AccountType extends Model
{


    public $table = 'account_types';




    public $fillable = [
        'name'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'name' => 'string'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    public function subs(){
        return $this->hasMany(AccountSub::class);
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
