<?php

namespace App\Repositories\Admin;

use App\Models\Admin\AccountSub;
use App\Repositories\BaseRepository;

/**
 * Class AccountSubRepository
 * @package App\Repositories\Admin
 * @version June 22, 2021, 2:26 pm UTC
*/

class AccountSubRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'account_type_id'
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
        return AccountSub::class;
    }
}
