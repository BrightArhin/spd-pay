<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Advice;
use App\Repositories\BaseRepository;

/**
 * Class AdviceRepository
 * @package App\Repositories\Admin
 * @version May 16, 2021, 10:55 am UTC
*/

class AdviceRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'bank_id',
        'bank_account_id',
        'branch_id',
        'from_date',
        'to_date',
        'status',
        'cashier_sign_id',
        'director_sign_id'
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
        return Advice::class;
    }
}
