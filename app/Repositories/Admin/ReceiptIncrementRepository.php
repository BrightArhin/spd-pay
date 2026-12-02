<?php

namespace App\Repositories\Admin;

use App\Models\Admin\ReceiptIncrement;
use App\Repositories\BaseRepository;

/**
 * Class ReceiptIncrementRepository
 * @package App\Repositories\Admin
 * @version November 6, 2021, 3:18 pm UTC
*/

class ReceiptIncrementRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'last_increment'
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
        return ReceiptIncrement::class;
    }
}
