<?php

namespace App\Repositories\Admin;

use App\Models\Admin\ChequeRecieval;
use App\Repositories\BaseRepository;

/**
 * Class ChequeRecievalRepository
 * @package App\Repositories\Admin
 * @version April 7, 2021, 7:28 am UTC
*/

class ChequeRecievalRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'receipient_name',
        'phone_number',
        'receipt_number',
        'date_received'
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
        return ChequeRecieval::class;
    }
}
