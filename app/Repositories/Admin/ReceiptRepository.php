<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Receipt;
use App\Repositories\BaseRepository;

/**
 * Class ReceiptRepository
 * @package App\Repositories\Admin
 * @version October 24, 2021, 10:40 am UTC
*/

class ReceiptRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'account_code_id',
        'payment_mode',
        'cheque_no'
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
        return Receipt::class;
    }
}
