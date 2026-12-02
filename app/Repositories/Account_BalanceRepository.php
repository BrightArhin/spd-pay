<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Account_Balance;
use App\Repositories\BaseRepository;

/**
 * Class Account_BalanceRepository
 * @package App\Repositories\Admin
 * @version October 7, 2021, 8:26 am UTC
*/

class Account_BalanceRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'bank_account_id',
        'prev_balance',
        'trans_type',
        'amount',
        'current_balance'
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
        return Account_Balance::class;
    }
}
