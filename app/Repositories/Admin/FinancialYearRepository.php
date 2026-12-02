<?php

namespace App\Repositories\Admin;

use App\Models\Admin\FinancialYear;
use App\Repositories\BaseRepository;

/**
 * Class FinancialYearRepository
 * @package App\Repositories\Admin
 * @version June 14, 2021, 7:23 am UTC
*/

class FinancialYearRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'start',
        'end'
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
        return FinancialYear::class;
    }
}
