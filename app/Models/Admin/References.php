<?php

namespace App\Models\Admin;

use Eloquent as Model;
use OwenIt\Auditing\Contracts\Auditable;


/**
 * Class References
 * @package App\Models\Admin
 * @version June 17, 2021, 11:08 am UTC
 *
 * @property Branch $branch
 * @property string $code
 * @property integer $bank_id
 * @property integer $increment
 */
class References extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;
    public $table = 'references';




    public $fillable = [
        'code',
        'branch_id',
        'increment',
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
        'branch_id' => 'integer',
        'increment' => 'integer'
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
    public function bank(){
        return $this->belongsTo(Bank::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
