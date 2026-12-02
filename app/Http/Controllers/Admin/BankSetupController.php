<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Bank;
use App\Models\Admin\BankAccount;
use App\Models\Admin\Branch;
use App\Models\Admin\Contact;
use App\Models\Admin\PV_Numbers;
use App\Models\Admin\References;
use Flash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * One place to set a bank up: its branches and, per branch, the accounts SPD pays from,
 * the contacts advice is emailed to, and the reference / PV number formats.
 *
 * Every change is a single targeted insert, update or delete. Nothing is deleted and
 * recreated, so transactions, advice, receipts and ledger entries keep their links.
 */
class BankSetupController extends Controller
{
    /** Items managed per branch: model, label and the form fields the page shows. */
    public const KINDS = [
        'accounts' => ['model' => BankAccount::class, 'label' => 'account'],
        'contacts' => ['model' => Contact::class, 'label' => 'contact'],
        'references' => ['model' => References::class, 'label' => 'reference format'],
        'pvs' => ['model' => PV_Numbers::class, 'label' => 'PV format'],
    ];

    public function show(Bank $bank)
    {
        $branches = $bank->branches()->orderBy('name')->get();
        $scoped = function (string $model) use ($bank) {
            return $model::where('bank_id', $bank->id)->orderBy('id')->get()->groupBy('branch_id');
        };

        $accounts = $scoped(BankAccount::class);
        $usage = DB::table('transactions')->where('bank_id', $bank->id)->whereNotNull('bank_account_id')
            ->select('bank_account_id', DB::raw('COUNT(*) as n'))->groupBy('bank_account_id')->pluck('n', 'bank_account_id');
        $sharedWith = DB::table('bank_branches')->whereIn('branch_id', $branches->pluck('id'))->where('bank_id', '!=', $bank->id)
            ->select('branch_id', DB::raw('COUNT(DISTINCT bank_id) as n'))->groupBy('branch_id')->pluck('n', 'branch_id');

        return view('admin.banks.setup', [
            'bank' => $bank,
            'branches' => $branches,
            'accounts' => $accounts,
            'contacts' => $scoped(Contact::class),
            'references' => $scoped(References::class),
            'pvs' => $scoped(PV_Numbers::class),
            'usage' => $usage,
            'sharedWith' => $sharedWith,
        ]);
    }

    // ------------------------------------------------------------------ Branches

    public function storeBranch(Request $request, Bank $bank): JsonResponse
    {
        $name = $this->branchName($request, $bank);

        // Branch names are shared between banks: reuse an existing one rather than duplicating it.
        $branch = Branch::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first() ?: Branch::create(['name' => $name]);
        $bank->branches()->syncWithoutDetaching([$branch->id]);

        return $this->done("Branch {$branch->name} added to {$bank->name}.", ['branch' => $branch->id]);
    }

    public function updateBranch(Request $request, Bank $bank, Branch $branch): JsonResponse
    {
        $this->ensureLinked($bank, $branch);
        $name = $this->branchName($request, $bank, $branch);

        $sharedWithOthers = DB::table('bank_branches')->where('branch_id', $branch->id)->where('bank_id', '!=', $bank->id)->exists();
        $sameName = mb_strtolower($name) === mb_strtolower($branch->name);
        $existing = $sameName ? null : Branch::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->where('id', '!=', $branch->id)->first();

        // A spelling/case fix, or a branch only this bank uses and no other branch has the new name.
        if ($sameName || (!$sharedWithOthers && !$existing)) {
            $branch->update(['name' => $name]);

            return $this->done("Branch renamed to {$name}.", ['branch' => $branch->id]);
        }

        // Move this bank's records to the branch with the new name (shared names stay single records).
        $target = DB::transaction(function () use ($bank, $branch, $name, $existing) {
            $target = $existing ?: Branch::create(['name' => $name]);
            foreach (['bank_accounts', 'contacts', 'references', 'p_v__numbers', 'transactions', 'advices'] as $table) {
                DB::table($table)->where('bank_id', $bank->id)->where('branch_id', $branch->id)->update(['branch_id' => $target->id]);
            }
            foreach (['receipts', 'account_balances'] as $table) {
                DB::table($table)->where('bank', $bank->id)->where('branch', $branch->id)->update(['branch' => $target->id]);
            }
            DB::table('bank_branches')->where('bank_id', $bank->id)->where('branch_id', $branch->id)->update(['branch_id' => $target->id]);
            if (!\App\Support\Usage::branchReferenced($branch->id)) {
                $branch->delete();
            }

            return $target;
        });

        $message = $sharedWithOthers
            ? "Branch renamed to {$name} for {$bank->name} only; other banks keep {$branch->name}."
            : "Branch renamed to {$name}.";

        return $this->done($message, ['branch' => $target->id]);
    }

    public function destroyBranch(Bank $bank, Branch $branch): JsonResponse
    {
        $this->ensureLinked($bank, $branch);
        $scope = ['bank_id' => $bank->id, 'branch_id' => $branch->id];

        $blockers = array_filter(\App\Support\Usage::bankBranchCounts($bank->id, $branch->id));
        if ($blockers) {
            $list = \App\Support\Usage::describe($blockers);

            return $this->refuse("{$branch->name} still has {$list}. Remove those first.");
        }

        DB::transaction(function () use ($bank, $branch, $scope) {
            Contact::where($scope)->delete();
            $bank->branches()->detach($branch->id);
            if (!\App\Support\Usage::branchReferenced($branch->id)) {
                $branch->delete();
            }
        });

        return $this->done("Branch {$branch->name} removed from {$bank->name}.");
    }

    // ------------------------------------------------------------------ Branch items

    public function storeItem(Request $request, Bank $bank, Branch $branch, string $kind): JsonResponse
    {
        $this->ensureLinked($bank, $branch);
        $data = $this->validateItem($request, $kind, $bank, $branch);
        $model = self::KINDS[$kind]['model'];
        $item = $model::create($data + ['bank_id' => $bank->id, 'branch_id' => $branch->id]);

        return $this->done(ucfirst(self::KINDS[$kind]['label']) . ' added to ' . $branch->name . '.', ['branch' => $branch->id, 'id' => $item->id]);
    }

    public function updateItem(Request $request, Bank $bank, Branch $branch, string $kind, int $id): JsonResponse
    {
        $item = $this->findItem($bank, $branch, $kind, $id);
        $data = $this->validateItem($request, $kind, $bank, $branch, $item);

        if ($kind === 'accounts' && array_key_exists('current_cheque_no', $data) && $data['current_cheque_no'] !== $item->current_cheque_no) {
            // Keep the "undo last cheque" value the cheque workflow relies on.
            $data['prev_cheque_no'] = $item->current_cheque_no;
        }
        $item->update($data);

        return $this->done(ucfirst(self::KINDS[$kind]['label']) . ' updated.', ['branch' => $branch->id, 'id' => $item->id]);
    }

    public function destroyItem(Bank $bank, Branch $branch, string $kind, int $id): JsonResponse
    {
        $item = $this->findItem($bank, $branch, $kind, $id);

        if ($kind === 'accounts') {
            $uses = array_filter([
                'transaction' => DB::table('transactions')->where('bank_account_id', $item->id)->count(),
                'advice' => DB::table('advices')->where('bank_account_id', $item->id)->count(),
                'receipt' => DB::table('receipts')->where('bank_account', $item->id)->count(),
                'balance entry' => DB::table('account_balances')->where('bank_account', $item->id)->count(),
            ]);
            if ($uses) {
                $list = \App\Support\Usage::describe($uses);

                return $this->refuse("Account {$item->account_number} is used by {$list}, so it can't be removed.");
            }
        }
        if ($kind === 'pvs' && ($n = DB::table('transactions')->where('pv_id', $item->id)->count())) {
            return $this->refuse("PV format {$item->code} is used by " . \App\Support\Usage::describe(['transaction' => $n]) . ", so it can't be removed.");
        }

        $item->delete();

        return $this->done(ucfirst(self::KINDS[$kind]['label']) . ' removed.', ['branch' => $branch->id]);
    }

    // ------------------------------------------------------------------ Helpers

    private function branchName(Request $request, Bank $bank, ?Branch $current = null): string
    {
        $request->validate(['name' => 'required|string|max:100'], [], ['name' => 'branch name']);
        $name = preg_replace('/\s+/', ' ', trim($request->input('name')));

        $taken = $bank->branches()->whereRaw('LOWER(branches.name) = ?', [mb_strtolower($name)])
            ->when($current, function ($q) use ($current) { $q->where('branches.id', '!=', $current->id); })
            ->value('branches.name');
        if ($taken) {
            abort(response()->json(['message' => 'Invalid', 'errors' => ['name' => ["{$bank->name} already has a branch called {$taken}."]]], 422));
        }

        return $name;
    }

    private function validateItem(Request $request, string $kind, Bank $bank, Branch $branch, $item = null): array
    {
        $ignore = $item ? $item->id : null;
        $scoped = function (string $table, string $column, bool $perBranch) use ($bank, $branch, $ignore) {
            $rule = Rule::unique($table, $column)->where('bank_id', $bank->id);
            if ($perBranch) $rule->where('branch_id', $branch->id);
            return $ignore ? $rule->ignore($ignore) : $rule;
        };

        switch ($kind) {
            case 'accounts':
                $rules = [
                    'account_number' => ['required', 'string', 'max:40', 'regex:/^[0-9A-Za-z][0-9A-Za-z\- ]*$/', $scoped('bank_accounts', 'account_number', false)],
                    'current_cheque_no' => ['nullable', 'regex:/^\d{1,20}$/'],
                ];
                $names = ['account_number' => 'account number', 'current_cheque_no' => 'last cheque number'];
                $messages = ['account_number.unique' => "{$bank->name} already has this account number."];
                break;
            case 'contacts':
                $rules = ['email' => ['required', 'email', 'max:191', $scoped('contacts', 'email', true)]];
                $names = ['email' => 'email address'];
                $messages = ['email.unique' => 'This branch already has this contact.'];
                break;
            default:
                $table = $kind === 'pvs' ? 'p_v__numbers' : 'references';
                $rules = [
                    'code' => ['required', 'string', 'max:50', $scoped($table, 'code', true)],
                    'increment' => ['nullable', 'integer', 'min:0', 'max:99999999'],
                ];
                $names = ['code' => 'format', 'increment' => 'last number used'];
                $messages = ['code.unique' => 'This branch already has this format.'];
        }

        $data = $request->validate($rules, $messages, $names);
        $data = array_map(function ($v) { return is_string($v) ? trim($v) : $v; }, $data);
        if (array_key_exists('increment', $data)) $data['increment'] = (int) ($data['increment'] ?? 0);
        if (array_key_exists('current_cheque_no', $data) && $data['current_cheque_no'] === '') $data['current_cheque_no'] = null;

        return $data;
    }

    private function findItem(Bank $bank, Branch $branch, string $kind, int $id)
    {
        $this->ensureLinked($bank, $branch);
        $model = self::KINDS[$kind]['model'];

        return $model::where('id', $id)->where('bank_id', $bank->id)->where('branch_id', $branch->id)->firstOrFail();
    }

    private function ensureLinked(Bank $bank, Branch $branch): void
    {
        abort_unless($bank->branches()->where('branches.id', $branch->id)->exists(), 404);
    }

    private function done(string $message, array $extra = []): JsonResponse
    {
        Flash::success($message);

        return response()->json(['message' => $message] + $extra);
    }

    private function refuse(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 409);
    }
}
