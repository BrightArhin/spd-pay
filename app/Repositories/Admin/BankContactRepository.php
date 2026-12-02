<?php

namespace App\Repositories\Admin;

use App\Models\Admin\BankContact;
use App\Models\Admin\Contact;
use App\Repositories\BaseRepository;

/**
 * Class BankContactRepository
 * @package App\Repositories\Admin
 * @version June 11, 2021, 11:27 am UTC
*/

class BankContactRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'bank_id',
        'contact_id'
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
        return Contact::class;
    }
}
