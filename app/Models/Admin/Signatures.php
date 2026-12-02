<?php

namespace App\Models\Admin;

use Eloquent as Model;



/**
 * Class Signatures
 * @package App\Models\Admin
 * @version May 16, 2021, 10:57 am UTC
 *
 * @property string $file_path
 */
class Signatures extends Model
{


    public $table = 'signatures';




    public $fillable = [
        'id',
        'file_path',
        'signature_for'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'file_path' => 'string'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [

    ];

    public $incrementing = false;


}
