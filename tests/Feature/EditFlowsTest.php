<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Edit and setup endpoints that guard money-related records. Every test rolls back. */
class EditFlowsTest extends TestCase
{
    use DatabaseTransactions;

    private $admin;
    private $bank;
    private $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        $this->bank = $this->row('banks', ['name' => 'Test Bank ' . uniqid()]);
        $this->branch = $this->row('branches', ['name' => 'Test Branch ' . uniqid()]);
        $this->row('bank_branches', ['bank_id' => $this->bank, 'branch_id' => $this->branch]);
    }

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function account(string $number, array $extra = []): int
    {
        return $this->row('bank_accounts', $extra + ['bank_id' => $this->bank, 'branch_id' => $this->branch, 'account_number' => $number]);
    }

    private function transaction(array $values): int
    {
        $payee = $this->row('payees', ['name' => 'Test Payee', 'type' => 'COMPANY']);

        return $this->row('transactions', $values + ['payee_id' => $payee, 'amount' => 100, 'user_id' => $this->admin->id, 'is_online' => 'NO']);
    }

    public function test_changing_bank_details_voids_the_cheque_on_the_old_account(): void
    {
        $old = $this->account('111', ['prev_cheque_no' => '099', 'current_cheque_no' => '100']);
        $new = $this->account('222');
        $pv = $this->row('p_v__numbers', ['code' => 'PV/T', 'increment' => 7, 'bank_id' => $this->bank, 'branch_id' => $this->branch]);
        $tx = $this->transaction(['status' => 'READY_FOR_ADVICE', 'bank_id' => $this->bank, 'branch_id' => $this->branch,
            'bank_account_id' => $old, 'cheque_no' => '100', 'pv_id' => $pv, 'transcode' => 'PV/T/26/7']);

        $this->actingAs($this->admin)
            ->patchJson('/admin/cc_edit_transaction', ['id' => $tx, 'bank_id' => $this->bank, 'branch_id' => $this->branch, 'bank_account_id' => $new, 'is_online' => 'off'])
            ->assertOk();

        $t = DB::table('transactions')->find($tx);
        $this->assertSame('BANK_DETAILS_ADDED', $t->status);
        $this->assertSame($new, (int) $t->bank_account_id);
        $this->assertNull($t->cheque_no);
        $this->assertNull($t->transcode);
        $this->assertSame('099', DB::table('bank_accounts')->find($old)->current_cheque_no);
        $this->assertSame(6, (int) DB::table('p_v__numbers')->find($pv)->increment);
    }

    public function test_pv_counter_is_kept_when_a_later_number_was_issued(): void
    {
        $acct = $this->account('333', ['current_cheque_no' => '205']);
        $pv = $this->row('p_v__numbers', ['code' => 'PV/T', 'increment' => 9, 'bank_id' => $this->bank, 'branch_id' => $this->branch]);
        $tx = $this->transaction(['status' => 'READY_FOR_ADVICE', 'bank_id' => $this->bank, 'branch_id' => $this->branch,
            'bank_account_id' => $acct, 'cheque_no' => '200', 'pv_id' => $pv, 'transcode' => 'PV/T/26/7']);

        $this->actingAs($this->admin)->patchJson('/admin/cc_edit_transaction', ['id' => $tx])->assertOk();

        $this->assertSame('PENDING', DB::table('transactions')->find($tx)->status);
        $this->assertSame('205', DB::table('bank_accounts')->find($acct)->current_cheque_no);
        $this->assertSame(9, (int) DB::table('p_v__numbers')->find($pv)->increment);
    }

    public function test_transactions_on_bank_advice_cannot_be_edited_by_any_route(): void
    {
        $tx = $this->transaction(['status' => 'ADVICE_SENT']);
        $type = $this->row('account_types', ['name' => 'Test Type ' . uniqid()]);
        $payee = DB::table('transactions')->find($tx)->payee_id;
        $edit = ['id' => $tx, 'payee_id' => $payee, 'amount' => 1, 'account_type_id' => $type];

        $this->actingAs($this->admin);
        $this->patchJson("/admin/transactions/{$tx}", $edit)->assertStatus(409);
        $this->postJson('/admin/fd_edit_transaction', $edit)->assertStatus(409);
        $this->patchJson('/admin/cc_edit_transaction', ['id' => $tx])->assertStatus(409);
        $this->assertEquals(100, DB::table('transactions')->find($tx)->amount);
    }

    public function test_a_branch_with_receipts_cannot_be_removed(): void
    {
        $acct = $this->account('444');
        $entry = $this->row('account_balances', ['bank_account' => $acct, 'bank' => $this->bank, 'branch' => $this->branch,
            'trans_type' => 'RECEIPTS', 'amount' => 10, 'prev_balance' => 0, 'current_balance' => 10]);
        $code = $this->row('receipt_codes', ['name' => 'Test Code', 'account_code' => 'T' . uniqid()]);
        $this->row('receipts', ['receipt_number' => 'T1', 'account_code_id' => $code, 'account_balance_id' => $entry, 'payee' => 'X',
            'amount' => 10, 'bank' => $this->bank, 'branch' => $this->branch, 'receipt_date' => now()->toDateString()]);

        $response = $this->actingAs($this->admin)
            ->deleteJson("/admin/banks/{$this->bank}/branches/{$this->branch}")
            ->assertStatus(409);
        $this->assertStringContainsString('1 receipt', $response->json('message'));
        $this->assertStringContainsString('1 balance entry', $response->json('message'));
        $this->assertNotNull(DB::table('branches')->find($this->branch));
    }

    public function test_renaming_to_an_existing_branch_name_reuses_that_branch(): void
    {
        $other = $this->row('branches', ['name' => 'Existing ' . uniqid()]);
        $acct = $this->account('555');

        $this->actingAs($this->admin)
            ->putJson("/admin/banks/{$this->bank}/branches/{$this->branch}", ['name' => DB::table('branches')->find($other)->name])
            ->assertOk();

        $this->assertSame($other, (int) DB::table('bank_accounts')->find($acct)->branch_id);
        $this->assertTrue(DB::table('bank_branches')->where(['bank_id' => $this->bank, 'branch_id' => $other])->exists());
        $this->assertNull(DB::table('branches')->find($this->branch));
    }

    public function test_first_receipt_starts_numbering_and_keeps_the_estate_flag(): void
    {
        DB::table('receipt_increments')->delete();
        $acct = $this->account('666');
        $code = $this->row('receipt_codes', ['name' => 'Test Code', 'account_code' => 'T' . uniqid()]);

        $this->actingAs($this->admin)->postJson('/admin/receipts', [
            'bank' => $this->bank, 'branch' => $this->branch, 'bank_account' => $acct, 'account_code_id' => $code,
            'payment_mode' => 'CASH', 'receipt_number' => 'CB 000001', 'amount' => 50, 'amount_in_words' => 'Fifty',
            'payee' => 'Test Payer', 'remark' => 'Test', 'receipt_date' => now()->toDateString(), 'isEstate' => 'on',
        ])->assertOk();

        $this->assertSame(1, (int) DB::table('receipt_increments')->value('last_increment'));
        $this->assertSame(1, (int) DB::table('receipts')->where('receipt_number', 'CB 000001')->where('payee', 'Test Payer')->value('isEstate'));
    }

    public function test_bulk_allocation_skips_and_reports_items_no_longer_pending(): void
    {
        $acct = $this->account('777');
        $pending = $this->transaction(['status' => 'PENDING']);
        $handled = $this->transaction(['status' => 'BANK_DETAILS_ADDED']);

        $this->actingAs($this->admin)
            ->postJson(route('approve_all'), ['trans' => [$pending, $handled], 'bank_id' => $this->bank, 'branch_id' => $this->branch, 'bank_account_id' => $acct])
            ->assertOk()
            ->assertJson(['updated' => 1, 'skipped' => 1])
            ->assertJsonFragment(['success' => '1 transaction allocated to account 777. 1 was no longer pending and was skipped.']);

        $this->assertSame((int) $acct, (int) DB::table('transactions')->where('id', $pending)->value('bank_account_id'));
    }

    public function test_completing_a_payment_saves_the_cheque_and_refuses_a_reused_number(): void
    {
        $frontDesk = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
        $acct = $this->account('888', ['current_cheque_no' => '000123']);
        $pv = $this->row('p_v__numbers', ['code' => 'PV/C', 'increment' => 4, 'bank_id' => $this->bank, 'branch_id' => $this->branch]);
        $first = $this->transaction(['status' => 'BANK_DETAILS_ADDED', 'bank_id' => $this->bank, 'branch_id' => $this->branch, 'bank_account_id' => $acct]);
        $second = $this->transaction(['status' => 'BANK_DETAILS_ADDED', 'bank_id' => $this->bank, 'branch_id' => $this->branch, 'bank_account_id' => $acct]);
        $save = function (int $id, array $over = []) use ($frontDesk, $acct, $pv) {
            return $this->actingAs($frontDesk)->from('/admin/complete_transDetails?id=' . $id)->post('/admin/save_f_complete', $over + [
                'id' => $id, 'bank_account_id' => $acct, 'cheque_no' => '000124', 'date' => '2026-12-07', 'pv_id' => $pv, 'transaction_pv' => 'PV/C/27/5',
            ]);
        };

        $this->actingAs($frontDesk)->get('/admin/complete_transDetails?id=' . $first)->assertOk()
            ->assertSee('Add cheque details')->assertSee('Use 000124');

        $save($first, ['pv_id' => ''])->assertSessionHasErrors('pv_id');
        $save($first)->assertRedirect(route('admin.transactions.complete'));
        $t = DB::table('transactions')->find($first);
        $this->assertSame(['READY_FOR_ADVICE', '000124', '2026-12-07'], [$t->status, $t->cheque_no, $t->date]);
        $this->assertSame('000124', DB::table('bank_accounts')->where('id', $acct)->value('current_cheque_no'));

        $save($second)->assertSessionHasErrors('cheque_no');
        $this->assertSame('BANK_DETAILS_ADDED', DB::table('transactions')->where('id', $second)->value('status'));
    }
}

