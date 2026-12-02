<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class Role
 * @package App\Models\Admin
 * @version May 24, 2021, 8:42 am UTC
 *
 * @property \Illuminate\Database\Eloquent\Collection $users
 * @property string $name
 */
class Role extends Model
{


    public $table = 'roles';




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

    public $incrementing = false;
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
    public function users()
    {
        return $this->hasMany(\App\Models\Admin\User::class);
    }
}
