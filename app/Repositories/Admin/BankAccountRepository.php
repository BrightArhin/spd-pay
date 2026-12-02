<?php

namespace App\Repositories\Admin;

use App\Models\Admin\BankAccount;
use App\Repositories\BaseRepository;

/**
 * Class BankAccountRepository
 * @package App\Repositories\Admin
 * @version April 5, 2021, 8:45 am UTC
*/

class BankAccountRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'bank_id',
        'account_number'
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
        return BankAccount::class;
    }
}
