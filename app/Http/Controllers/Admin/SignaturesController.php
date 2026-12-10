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
 * Signatures belong to users. Only admins upload, replace or remove them
 * (Setup → Access → Signatures); signers can view their own under "My signature".
 */
class SignaturesController extends AppBaseController
{
    use Concerns\PaginatesLists;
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

    public function index(Request $request)
    {
        $signers = self::signerRoles();
        $term = $this->listTerm($request);
        $placeholders = implode(',', array_fill(0, count($signers), '?'));

        // Signers first, then everyone else, by name.
        $query = User::query()->select('users.*')
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->with(['role', 'activeSignature.uploader'])
            ->orderByRaw("CASE WHEN roles.name IN ($placeholders) THEN 0 ELSE 1 END", $signers)
            ->orderBy('users.name');
        $this->searchWords($query, $term, function ($q, $like) {
            $q->where('users.name', 'like', $like)->orWhere('users.email', 'like', $like)->orWhere('roles.name', 'like', $like);
        });
        $users = $this->paginateList($query);

        $missing = User::whereHas('role', function ($q) use ($signers) { $q->whereIn('name', $signers); })
            ->whereDoesntHave('signatures', function ($q) { $q->where('is_active', true); })
            ->count();

        return view('admin.signatures.index', compact('users', 'missing', 'term'));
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

    /** Read-only: signers can check what is on file, but only an admin uploads or replaces it. */
    public function mine()
    {
        $user = Auth::user()->load(['role', 'activeSignature.uploader']);
        $history = $user->signatures()->where('is_active', false)->latest('id')->take(5)->get();
        $isAdmin = optional($user->role)->name === Navigation::ADMIN;

        return view('admin.signatures.mine', compact('user', 'history', 'isAdmin'));
    }

    /** Streams a signature image to signed-in users only; the files are not publicly reachable. */
    public function image($id)
    {
        $signature = UserSignature::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($signature->file_path), 404);

        $response = response()->file(Storage::disk('local')->path($signature->file_path), ['Cache-Control' => 'max-age=86400']);
        // response()->file() marks every file "public": a shared cache such as Cloudflare must never keep a signature.
        $response->setPrivate();

        return $response;
    }
}
