<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Payee;
use App\Repositories\BaseRepository;

/**
 * Class PayeeRepository
 * @package App\Repositories\Admin
 * @version April 5, 2021, 8:52 am UTC
*/

class PayeeRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'phone_number',
        'type'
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
        return Payee::class;
    }
}
