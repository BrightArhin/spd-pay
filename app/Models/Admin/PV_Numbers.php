<?php

namespace App\Models\Admin;

use Eloquent as Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Class PV_Numbers
 * @package App\Models\Admin
 * @version June 17, 2021, 11:15 am UTC
 *
 * @property \App\Models\Admin\Branches $branches
 * @property string $code
 * @property integer $increment
 * @property integer $branch_id
 */
class PV_Numbers extends Model implements Auditable 
{

    use \OwenIt\Auditing\Auditable;
    public $table = 'p_v__numbers';




    public $fillable = [
        'code',
        'increment',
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
        'code' => 'string',
        'increment' => 'integer',
        'branch_id' => 'integer'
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

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
