<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Branch
 * @package App\Models\Admin
 * @version April 5, 2021, 8:33 am UTC
 *
 * @property \Illuminate\Database\Eloquent\Collection $banks
 * @property string $name
 */
class Branch extends Model
{
   // use SoftDeletes;


    public $table = 'branches';


   // protected $dates = ['deleted_at'];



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
        'name'=>'required'
    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     **/
    public function banks()
    {
        return $this->belongsToMany(Bank::class, 'bank_branches');
    }

    public function accounts(){
        return $this->hasMany(BankAccount::class);
    }
    public function contacts(){
        return $this->hasMany(Contact::class);
    }

    public function references(){
        return $this->hasMany(References::class);
    }
    public function pvs(){
        return $this->hasMany(PV_Numbers::class);
    }
}
