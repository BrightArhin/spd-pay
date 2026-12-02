<?php

namespace App\Repositories\Admin;

use App\Models\Admin\ReceiptCodes;
use App\Repositories\BaseRepository;

/**
 * Class ReceiptCodesRepository
 * @package App\Repositories\Admin
 * @version October 24, 2021, 10:36 am UTC
*/

class ReceiptCodesRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'acount_code'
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
        return ReceiptCodes::class;
    }
}
