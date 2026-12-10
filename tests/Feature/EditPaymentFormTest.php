<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Correcting a payment after the Chief Cashier added the bank details ("Details added" or
 * "Ready for advice") failed with "The account type id field is required": the form's account
 * type list had a different name from the one its script read, so the account type was never sent.
 */
class EditPaymentFormTest extends TestCase
{
    use DatabaseTransactions;

    private $frontDesk;
    private $type;
    private $sub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->frontDesk = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
        $this->type = $this->row('account_types', ['name' => 'Test Operations']);
        $this->sub = $this->row('account_subs', ['name' => 'Test General', 'account_type_id' => $this->type]);
    }

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function payment(string $status): int
    {
        $bank = $this->row('banks', ['name' => 'Test Bank ' . uniqid()]);
        $branch = $this->row('branches', ['name' => 'Test Branch ' . uniqid()]);
        $this->row('bank_branches', ['bank_id' => $bank, 'branch_id' => $branch]);
        $payee = $this->row('payees', ['name' => 'Test Payee', 'type' => 'COMPANY']);

        return $this->row('transactions', [
            'payee_id' => $payee, 'amount' => 125.50, 'narration' => 'Test payment', 'v_date' => '2026-12-01',
            'status' => $status, 'user_id' => $this->frontDesk->id, 'is_online' => 'NO',
            'bank_id' => $bank, 'branch_id' => $branch, 'account_type_id' => $this->type, 'account_sub_id' => $this->sub,
        ]);
    }

    public function test_the_form_after_bank_details_sends_the_account_type_it_shows(): void
    {
        $html = $this->actingAs($this->frontDesk)->get(route('admin.transactions.edit', $this->payment('BANK_DETAILS_ADDED')))
            ->assertOk()->getContent();

        // The list the script reads is the list on the form, with the saved choice selected (not a disabled stand-in).
        $this->assertMatchesRegularExpression('/<select[^>]*id="account_type_id"[^>]*name="account_type_id"|<select[^>]*name="account_type_id"[^>]*id="account_type_id"/', $html);
        $this->assertMatchesRegularExpression('/<option value="' . $this->type . '" selected="selected">Test Operations<\/option>/', $html);
        $this->assertMatchesRegularExpression('/<option value="' . $this->sub . '" selected="selected">Test General<\/option>/', $html);
        $this->assertStringNotContainsString('id="account_type" ', $html);
        $this->assertStringNotContainsString('disabled="true"', $html);
        // One amount box only: a second, ignored copy was easy to type into.
        $this->assertSame(1, substr_count($html, 'name="amount"'));
        // The voucher date on the form is sent, so changing it is kept.
        $this->assertStringContainsString("v_date: \$('#v_date').val()", $html);
    }

    public function test_the_correction_is_saved(): void
    {
        $id = $this->payment('READY_FOR_ADVICE');
        $payee = $this->row('payees', ['name' => 'Other Payee', 'type' => 'COMPANY']);

        $this->actingAs($this->frontDesk)->postJson('/admin/fd_edit_transaction', [
            'id' => $id, 'payee_id' => $payee, 'amount' => '130.00', 'narration' => 'Corrected',
            'account_type_id' => $this->type, 'account_sub_id' => $this->sub, 'v_date' => '2026-12-03',
        ])->assertOk()->assertJson(['success' => 'Transaction updated successfully']);

        $row = DB::table('transactions')->find($id);
        $this->assertSame($payee, (int) $row->payee_id);
        $this->assertEquals(130.00, (float) $row->amount);
        $this->assertSame('Corrected', $row->narration);
        $this->assertSame('2026-12-03', substr((string) $row->v_date, 0, 10));
        $this->assertSame('READY_FOR_ADVICE', $row->status);
    }

    public function test_the_pending_form_sends_the_voucher_date(): void
    {
        $html = $this->actingAs($this->frontDesk)->get(route('admin.transactions.edit', $this->payment('PENDING')))->assertOk()->getContent();

        $this->assertStringContainsString("v_date: \$('#v_date').val()", $html);
        $this->assertMatchesRegularExpression('/<option value="' . $this->type . '" selected="selected">Test Operations<\/option>/', $html);
    }

    public function test_changing_the_account_type_replaces_the_sub_category_list(): void
    {
        $html = $this->actingAs($this->frontDesk)->get(route('admin.transactions.edit', $this->payment('BANK_DETAILS_ADDED')))->getContent();

        $this->assertStringContainsString("\$('#account_sub_id').empty()", $html);
    }
}
