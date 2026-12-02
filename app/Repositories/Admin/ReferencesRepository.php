<?php

namespace App\Repositories\Admin;

use App\Models\Admin\References;
use App\Repositories\BaseRepository;

/**
 * Class ReferencesRepository
 * @package App\Repositories\Admin
 * @version June 17, 2021, 11:08 am UTC
*/

class ReferencesRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'code',
        'bank_id',
        'increment'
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
        return References::class;
    }
}
