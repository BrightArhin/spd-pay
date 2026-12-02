<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class AccountSub
 * @package App\Models\Admin
 * @version June 22, 2021, 2:26 pm UTC
 *
 * @property \App\Models\Admin\AccountType $accountType
 * @property string $name
 * @property integer $account_type_id
 */
class AccountSub extends Model
{


    public $table = 'account_subs';




    public $fillable = [
        'name',
        'account_type_id'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'name' => 'string',
        'account_type_id' => 'integer'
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
    public function account_type()
    {
        return $this->belongsTo(AccountType::class);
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
