<?php

namespace App\Models;

use App\Models\Admin\Advice;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/** One copy of a bank advice emailed to a bank: who sent it, to whom, and the file's fingerprint. */
class AdviceSend extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['advice_id', 'user_id', 'recipients', 'copied_to', 'document_hash', 'file_path'];

    protected $casts = ['recipients' => 'array', 'copied_to' => 'array'];

    public function advice()
    {
        return $this->belongsTo(Advice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
