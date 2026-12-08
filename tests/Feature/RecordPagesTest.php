<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Create, edit and detail pages use the SPD layout and show names rather than database ids. Every test rolls back. */
class RecordPagesTest extends TestCase
{
    use DatabaseTransactions;

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    public function test_every_record_page_renders_in_the_new_layout_with_readable_values(): void
    {
        $admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        $bank = $this->row('banks', ['name' => 'Layout Test Bank']);
        $branch = $this->row('branches', ['name' => 'Layout Test Branch']);
        $bankBranch = $this->row('bank_branches', ['bank_id' => $bank, 'branch_id' => $branch]);
        $account = $this->row('bank_accounts', ['bank_id' => $bank, 'branch_id' => $branch, 'account_number' => 'LT-0042', 'current_cheque_no' => '000777']);
        $type = $this->row('account_types', ['name' => 'Layout Type']);
        $payee = $this->row('payees', ['name' => 'Layout Payee', 'type' => 'COMPANY', 'phone_number' => '244123456']);
        $code = $this->row('receipt_codes', ['name' => 'Layout Fees', 'account_code' => 'LT99']);
        $tx = $this->row('transactions', ['payee_id' => $payee, 'amount' => 321.5, 'status' => 'READY_FOR_ADVICE', 'bank_id' => $bank, 'branch_id' => $branch,
            'bank_account_id' => $account, 'cheque_no' => '000777', 'date' => '2026-12-03', 'transcode' => 'PV/LT/27/1', 'user_id' => $admin->id, 'is_online' => 'NO']);

        $ledger = $this->row('account_balances', ['trans_type' => 'RECEIPTS', 'amount' => 50, 'prev_balance' => 0, 'current_balance' => 50,
            'bank_account' => $account, 'bank' => $bank, 'branch' => $branch]);

        $records = [
            'accountBalances' => [$ledger, ['Receipts', 'Layout Test Bank', 'LT-0042']],
            'accountSubs' => [$this->row('account_subs', ['name' => 'layout sub', 'account_type_id' => $type]), ['Layout Type']],
            'accountTypes' => [$type, ['Layout Type']],
            'bankAccounts' => [$account, ['LT-0042', 'Layout Test Bank', 'Layout Test Branch', '000777']],
            'bankBranches' => [$bankBranch, ['Layout Test Bank', 'Layout Test Branch']],
            'branches' => [$branch, ['Layout Test Branch']],
            'chequeRecievals' => [$this->row('cheque_recievals', ['recipient_name' => 'Kofi Collector', 'phone_number' => '244000111', 'receipt_number' => 'R-77', 'transcode' => 'PV/LT/27/1', 'date_received' => '2026-12-04']), ['Kofi Collector', '4 Dec 2026']],
            'contacts' => [$this->row('contacts', ['email' => 'layout@bank.test', 'bank_id' => $bank, 'branch_id' => $branch]), ['layout@bank.test', 'Layout Test Bank']],
            'financialYears' => [$this->row('financial_years', ['start' => 2030, 'end' => 2031]), ['Financial year 2030–2031']],
            'pVNumbers' => [$this->row('p_v__numbers', ['code' => 'PV/LT', 'increment' => 3, 'bank_id' => $bank, 'branch_id' => $branch]), ['PV/LT', 'Layout Test Branch']],
            'payees' => [$payee, ['Layout Payee', 'Company']],
            'receiptCodes' => [$code, ['Layout Fees', 'LT99']],
            'receiptIncrements' => [$this->row('receipt_increments', ['last_increment' => 41]), ['CB 000041', 'CB 000042']],
            'receipts' => [$this->row('receipts', ['receipt_number' => 'CB 009001', 'account_code_id' => $code, 'account_balance_id' => $ledger, 'payee' => 'Layout Payer',
                'amount' => 75, 'payment_mode' => 'CASH', 'bank' => $bank, 'branch' => $branch, 'bank_account' => $account]), ['CB 009001', 'LAYOUT PAYER', 'LT99 Layout Fees', 'Layout Test Bank, Layout Test Branch']],
            'references' => [$this->row('references', ['code' => 'SPD/LT', 'bank_id' => $bank, 'branch_id' => $branch, 'increment' => 2]), ['SPD/LT', 'Layout Test Bank']],
            'roles' => [$admin->role_id, ['Admin']],
            'users' => [$admin->id, [$admin->email, 'Admin']],
            'transactions' => [$tx, ['LAYOUT PAYEE', '321.50', '000777', '03 Dec 2026', 'PV/LT/27/1', 'Ready for advice']],
        ];

        $this->actingAs($admin);
        foreach ($records as $name => [$id, $expected]) {
            $page = $this->get(route("admin.$name.show", $id))->assertOk();
            $html = $page->getContent();
            $this->assertStringContainsString('spd-back', $html, "$name detail page uses the new layout");
            $this->assertStringNotContainsString('class="breadcrumb"', $html, "$name detail page has no old breadcrumb");
            foreach ($expected as $text) {
                $page->assertSee($text);
            }
        }

        foreach (['accountSubs', 'accountTypes', 'bankAccounts', 'branches', 'contacts', 'financialYears', 'pVNumbers', 'payees', 'receiptCodes', 'references', 'roles', 'users', 'receipts'] as $name) {
            $create = $this->get(route("admin.$name.create"));
            if ($create->isOk()) {
                $this->assertStringContainsString('spd-form-card', $create->getContent(), "$name create page uses the new layout");
            }
            $edit = $this->get(route("admin.$name.edit", $records[$name][0]));
            if ($edit->isOk()) {
                $this->assertStringContainsString('spd-form-card', $edit->getContent(), "$name edit page uses the new layout");
            }
        }
    }

    public function test_ledger_entry_types_use_the_same_plain_names_everywhere(): void
    {
        $admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        $bank = $this->row('banks', ['name' => 'Names Test Bank']);
        $branch = $this->row('branches', ['name' => 'Names Test Branch']);
        $account = $this->row('bank_accounts', ['bank_id' => $bank, 'branch_id' => $branch, 'account_number' => 'NT-0001']);
        $entry = $this->row('account_balances', ['trans_type' => 'TRANSFER_DEBIT', 'amount' => 20, 'prev_balance' => 0, 'current_balance' => -20,
            'bank_account' => $account, 'bank' => $bank, 'branch' => $branch]);
        $this->actingAs($admin);

        $create = $this->get(route('admin.accountBalances.create'))->assertOk();
        $create->assertSeeInOrder(['Entry type', 'Opening balance', 'Transfer in', 'Interest', 'Receipts', 'Bank charges', 'Other payment']);
        $create->assertDontSee('Initial Deposit')->assertDontSee('Funds Transfer')->assertDontSee('Trans Type');

        $edit = $this->get(route('admin.accountBalances.edit', $entry))->assertOk()->assertSee('NT-0001')->assertSee('Names Test Branch');
        $this->assertMatchesRegularExpression('/value="TRANSFER_DEBIT"[^>]*\sselected\s*>Other payment</', $edit->getContent());
        $this->get(route('admin.accountBalances.show', $entry))->assertOk()->assertSee('Other payment');

        $this->patch(route('admin.accountBalances.update', $entry), ['trans_type' => 'NOT_A_TYPE'])->assertSessionHasErrors('trans_type');
        $this->patch(route('admin.accountBalances.update', $entry), ['trans_type' => 'CHARGES', 'bank_account' => $account])->assertRedirect();
        $this->assertSame('CHARGES', DB::table('account_balances')->where('id', $entry)->value('trans_type'));
    }

    public function test_sign_in_support_pages_use_the_new_design(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?')->assertSee('auth__panel', false);
        $this->get(route('password.reset', 'some-token'))->assertOk()->assertSee('Choose a new password');
        $this->get(route('login'))->assertOk()->assertSee('Forgot your password?');
    }
}
