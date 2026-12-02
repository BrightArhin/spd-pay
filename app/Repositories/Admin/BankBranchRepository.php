<?php

namespace App\Repositories\Admin;

use App\Models\Admin\BankBranch;
use App\Repositories\BaseRepository;

/**
 * Class BankBranchRepository
 * @package App\Repositories\Admin
 * @version April 5, 2021, 8:29 am UTC
*/

class BankBranchRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'bank_id',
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
        return BankBranch::class;
    }
}
