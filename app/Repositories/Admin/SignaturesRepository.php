<?php

namespace App\Repositories\Admin;

use App\Models\Admin\Signatures;
use App\Repositories\BaseRepository;

/**
 * Class SignaturesRepository
 * @package App\Repositories\Admin
 * @version May 16, 2021, 10:57 am UTC
*/

class SignaturesRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'file_path'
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
        return Signatures::class;
    }
}
