<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class BankBranch
 * @package App\Models\Admin
 * @version April 5, 2021, 8:29 am UTC
 *
 * @property integer $bank_id
 * @property integer $branch_id
 */
class BankBranch extends Model
{
    //use SoftDeletes;


    public $table = 'bank_branches';


    //protected $dates = ['deleted_at'];



    public $fillable = [
        'bank_id',
        'branch_id'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'bank_id' => 'integer',
        'branch_id' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    public function bank(){
        return $this->belongsTo(Bank::class);
    }

    public function branch (){
        return $this->belongsTo(Branch::class);
    }


}
