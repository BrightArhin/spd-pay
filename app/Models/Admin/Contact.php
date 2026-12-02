<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class Contact
 * @package App\Models\Admin
 * @version June 11, 2021, 11:23 am UTC
 *
 * @property \Illuminate\Database\Eloquent\Collection $banks
 * @property string $email
 */
class Contact extends Model
{


    public $table = 'contacts';




    public $fillable = [
        'email',
        'branch_id',
        'bank_id'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'email' => 'string',

    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     **/
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
