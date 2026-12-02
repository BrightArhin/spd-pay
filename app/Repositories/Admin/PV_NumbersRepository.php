<?php

namespace App\Repositories\Admin;

use App\Models\Admin\PV_Numbers;
use App\Repositories\BaseRepository;

/**
 * Class PV_NumbersRepository
 * @package App\Repositories\Admin
 * @version June 17, 2021, 11:15 am UTC
*/

class PV_NumbersRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'code',
        'increment',
        'branch_id'
    ];

    /**
     * Return searchable fields
     *
     * @return array
     */
    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    /**
     * Configure the Model
     **/
    public function model()
    {
        return PV_Numbers::class;
    }
}
