<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;

/**
 * A user's signature image. Files live on the private "local" disk and are served
 * to signed-in users through the admin.userSignatures.image route.
 */
class UserSignature extends Model
{
    public $table = 'user_signatures';

    protected $fillable = ['user_id', 'file_path', 'is_active', 'uploaded_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Relative URL, so stored advice HTML survives domain changes. */
    public function imageUrl(): string
    {
        return route('admin.userSignatures.image', $this->id, false);
    }

    /**
     * Make $file the user's active signature. The previous one is kept (inactive) because
     * advice already signed with it still shows it.
     */
    public static function replaceFor(User $user, UploadedFile $file, ?int $uploadedBy): self
    {
        $path = $file->store('signatures/' . $user->id, 'local');

        return DB::transaction(function () use ($user, $path, $uploadedBy) {
            static::where('user_id', $user->id)->where('is_active', true)->update(['is_active' => false]);

            return static::create([
                'user_id' => $user->id,
                'file_path' => $path,
                'is_active' => true,
                'uploaded_by' => $uploadedBy,
            ]);
        });
    }
}
