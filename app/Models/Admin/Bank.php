<?php

namespace App\Models\Admin;

use Eloquent as Model;
use Illuminate\Database\Eloquent\SoftDeletes;


/**
 * Class Bank
 * @package App\Models\Admin
 * @version April 3, 2021, 1:05 pm UTC
 *
 * @property integer $name
 */
class Bank extends Model
{
    //use SoftDeletes;


    public $table = 'banks';


    //protected $dates = ['deleted_at'];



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

    public function accounts(){
        return $this->hasMany(BankAccount::class);
    }
    public function contacts(){
        return $this->hasMany(Contact::class);
    }

    public function branches(){
        return $this->belongsToMany(Branch::class,'bank_branches');
    }

    public function transactions(){
        return $this->hasMany(Transaction::class);
    }




}

