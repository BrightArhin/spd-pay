<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Models\User;
use App\Models\UserSignature;
use App\Support\Navigation;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Signatures belong to users. Admins manage everyone's (Setup → Access → Signatures);
 * any signer can manage their own under "My signature".
 */
class SignaturesController extends AppBaseController
{
    private const FILE_RULES = 'required|file|mimes:png,jpg,jpeg|max:2048|dimensions:min_width=120,min_height=40';

    /** Roles that sign bank advice. */
    public static function signerRoles(): array
    {
        return array_merge([Navigation::CHIEF_CASHIER], Navigation::FINANCE_APPROVERS);
    }

    public static function isSigner(?User $user): bool
    {
        $role = optional(optional($user)->role)->name;

        return $role === Navigation::ADMIN || in_array($role, self::signerRoles(), true);
    }

    public function index()
    {
        $users = User::with(['role', 'activeSignature.uploader'])->get()
            ->sortBy(function ($user) {
                // Signers first, then everyone else.
                return (in_array(optional($user->role)->name, self::signerRoles(), true) ? '0' : '1') . strtolower($user->name);
            })->values();

        $missing = $users->filter(function ($u) {
            return in_array(optional($u->role)->name, self::signerRoles(), true) && !$u->activeSignature;
        })->count();

        return view('admin.signatures.index', compact('users', 'missing'));
    }

    public function create(Request $request)
    {
        $users = User::with(['role', 'activeSignature'])->orderBy('name')->get();
        $selected = (int) $request->query('user_id');

        return view('admin.signatures.create', compact('users', 'selected'));
    }

    public function store(Request $request)
    {
        $request->validate(['user_id' => 'required|integer|exists:users,id', 'file' => self::FILE_RULES]);
        $user = User::findOrFail($request->user_id);

        UserSignature::replaceFor($user, $request->file('file'), Auth::id());

        Flash::success('Signature saved for ' . $user->name . '. It is used whenever they sign, whatever their role.');

        return redirect(route('admin.signatures.index'));
    }

    /** Removes a user's active signature. The file is kept for advice already signed with it. */
    public function destroy($id)
    {
        $signature = UserSignature::with('user')->find($id);
        if (!$signature) {
            Flash::error('Signature not found');

            return redirect(route('admin.signatures.index'));
        }

        $signature->update(['is_active' => false]);
        Flash::success('Signature removed for ' . optional($signature->user)->name . '. Advice they already signed is unchanged.');

        return redirect(route('admin.signatures.index'));
    }

    public function mine()
    {
        $user = Auth::user()->load(['role', 'activeSignature']);
        $history = $user->signatures()->where('is_active', false)->latest('id')->take(5)->get();

        return view('admin.signatures.mine', compact('user', 'history'));
    }

    public function storeMine(Request $request)
    {
        $request->validate(['file' => self::FILE_RULES]);
        UserSignature::replaceFor(Auth::user(), $request->file('file'), Auth::id());

        Flash::success('Your signature has been updated. It will be used the next time you sign.');

        return redirect(route('mySignature.edit'));
    }

    /** Streams a signature image to signed-in users only; the files are not publicly reachable. */
    public function image($id)
    {
        $signature = UserSignature::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($signature->file_path), 404);

        return response()->file(Storage::disk('local')->path($signature->file_path), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
