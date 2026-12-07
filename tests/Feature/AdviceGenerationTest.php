<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Finding cheques for a new bank advice by period and account. Every test rolls back. */
class AdviceGenerationTest extends TestCase
{
    use DatabaseTransactions;

    private $frontDesk;
    private $gcb;
    private $eco;
    private $branch;
    private $gcbAccount;
    private $ecoAccount;

    protected function setUp(): void
    {
        parent::setUp();
        $this->frontDesk = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
        $this->gcb = DB::table('banks')->insertGetId(['name' => 'GCB Test']);
        $this->eco = DB::table('banks')->insertGetId(['name' => 'Eco Test']);
        // Both banks have a branch called the same thing, which is one shared branch row.
        $this->branch = DB::table('branches')->insertGetId(['name' => 'Accra Main Test']);
        DB::table('bank_branches')->insert([['bank_id' => $this->gcb, 'branch_id' => $this->branch], ['bank_id' => $this->eco, 'branch_id' => $this->branch]]);
        $this->ecoAccount = DB::table('bank_accounts')->insertGetId(['bank_id' => $this->eco, 'branch_id' => $this->branch, 'account_number' => 'ECO-1']);
        $this->gcbAccount = DB::table('bank_accounts')->insertGetId(['bank_id' => $this->gcb, 'branch_id' => $this->branch, 'account_number' => 'GCB-1']);
        DB::table('references')->insert([
            ['code' => 'REF/ECO', 'bank_id' => $this->eco, 'branch_id' => $this->branch],
            ['code' => 'REF/GCB', 'bank_id' => $this->gcb, 'branch_id' => $this->branch],
        ]);
        $payee = DB::table('payees')->insertGetId(['name' => 'Ama Serwaa', 'type' => 'COMPANY']);
        foreach ([['000201', '2026-11-20'], ['000202', '2026-12-01'], ['000203', '2026-12-03']] as [$cheque, $date]) {
            DB::table('transactions')->insert([
                'payee_id' => $payee, 'amount' => 100, 'cheque_no' => $cheque, 'date' => $date, 'status' => 'READY_FOR_ADVICE',
                'bank_id' => $this->gcb, 'branch_id' => $this->branch, 'bank_account_id' => $this->gcbAccount,
                'user_id' => $this->frontDesk->id, 'is_online' => 'NO',
            ]);
        }
    }

    private function search(array $params)
    {
        return $this->actingAs($this->frontDesk)->postJson(route('admin.bank.getBankAdvice'), $params + [
            'bank' => $this->gcb, 'bank_account_id' => $this->gcbAccount, 'is_online' => 'NO',
        ]);
    }

    public function test_only_the_chosen_banks_accounts_and_references_are_offered(): void
    {
        $this->actingAs($this->frontDesk)
            ->postJson(route('admin.bank.getBankAccounts'), ['branch_id' => $this->branch, 'bank_id' => $this->gcb])
            ->assertOk()
            ->assertJsonCount(1, 'success.bank_accounts')
            ->assertJsonPath('success.bank_accounts.0.account_number', 'GCB-1')
            ->assertJsonCount(1, 'success.references')
            ->assertJsonPath('success.references.0.code', 'REF/GCB');
    }

    public function test_cheques_in_the_period_are_found_including_both_end_days(): void
    {
        $rows = $this->search(['from' => '2026-12-01', 'to' => '2026-12-03'])->assertOk()->json('success.advice');
        $this->assertSame(['000202', '000203'], array_column($rows, 'cheque_no'));

        $one = $this->search(['from' => '2026-12-03', 'to' => ''])->json('success.advice');
        $this->assertSame(['000203'], array_column($one, 'cheque_no'), 'A single day is enough');
    }

    public function test_an_empty_period_says_where_the_waiting_cheques_are(): void
    {
        $this->search(['from' => '2026-12-02', 'to' => '2026-12-02'])->assertOk()->assertExactJson([
            'error' => 'No cheques for this account are dated 2 Dec 2026. 3 are waiting for advice, dated from 20 Nov 2026 to 3 Dec 2026. Change the period to include them.',
        ]);
        $this->search(['from' => '', 'to' => ''])->assertJsonFragment(['error' => 'Choose the period: the first and last cheque dates to include.']);
    }

    public function test_submitting_an_advice_only_takes_cheques_still_waiting_on_that_account(): void
    {
        $ref = DB::table('references')->where('code', 'REF/GCB')->value('id');
        $ids = DB::table('transactions')->where('bank_account_id', $this->gcbAccount)->orderBy('cheque_no')->pluck('id');
        DB::table('transactions')->where('id', $ids[0])->update(['status' => 'AWAITING']);
        $submit = function () use ($ref, $ids) {
            return $this->actingAs($this->frontDesk)->postJson('/admin/okForCheques', [
                'bank_id' => $this->gcb, 'branch_id' => $this->branch, 'bank_account_id' => $this->gcbAccount, 'ref_id' => $ref,
                'ad_ref' => 'REF/GCB/2027/1', 'from' => '2026-11-01', 'to' => '2026-12-31', 'is_online' => 'NO',
                'advicePayees' => $ids->map(function ($id) { return ['id' => $id]; })->all(),
            ]);
        };

        $submit()->assertOk()->assertJson(['count' => 2, 'skipped' => 1]);
        $this->assertSame(1, DB::table('advices')->where('reference', 'REF/GCB/2027/1')->count());
        $this->assertSame(1, (int) DB::table('references')->where('id', $ref)->value('increment'));

        // Sent twice (another tab, a colleague): nothing is left, so no empty advice and no number used up.
        $submit()->assertOk()->assertJsonStructure(['error']);
        $this->assertSame(1, DB::table('advices')->where('reference', 'REF/GCB/2027/1')->count());
        $this->assertSame(1, (int) DB::table('references')->where('id', $ref)->value('increment'));
    }
}

