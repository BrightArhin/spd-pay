<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Thermal receipt printed when a receipt is issued. Every test rolls back. */
class ReceiptPrintTest extends TestCase
{
    use DatabaseTransactions;

    private $admin;
    private $account;
    private $code;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        $bank = $this->row('banks', ['name' => 'Receipt Bank ' . uniqid()]);
        $branch = $this->row('branches', ['name' => 'Receipt Branch ' . uniqid()]);
        $this->account = $this->row('bank_accounts', ['bank_id' => $bank, 'branch_id' => $branch, 'account_number' => '9988776655']);
        $this->code = $this->row('receipt_codes', ['name' => 'Licence fees', 'account_code' => 'RC' . substr(uniqid(), -6)]);
        DB::table('receipt_increments')->delete();
        $this->row('receipt_increments', ['last_increment' => 41]);
    }

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function issue(array $overrides = [])
    {
        return $this->actingAs($this->admin)->postJson('/admin/receipts', $overrides + [
            'bank_account' => $this->account, 'account_code_id' => $this->code, 'payment_mode' => 'CHEQUE', 'cheque_no' => '204518',
            'receipt_number' => 'CB 999999', 'amount' => '1250.50', 'amount_in_words' => 'typed by hand',
            'payee' => 'Asante Seed Farms', 'remark' => 'Seed certification fee', 'receipt_date' => '2026-12-04',
        ]);
    }

    public function test_issuing_numbers_on_the_server_and_opens_the_thermal_receipt(): void
    {
        $response = $this->issue()->assertOk()->assertJson(['receipt_number' => 'CB 000042']);
        $id = $response->json('receipt_id');
        $this->assertStringContainsString("/admin/receipts/{$id}/print?autoprint=1", $response->json('print_url'));

        $receipt = DB::table('receipts')->find($id);
        $this->assertSame('CB 000042', $receipt->receipt_number);
        $this->assertSame($this->admin->id, (int) $receipt->issued_by);
        $this->assertSame(42, (int) DB::table('receipt_increments')->value('last_increment'));

        $page = $this->get(route('admin.receipts.print', $id))->assertOk()
            ->assertSee('OFFICIAL RECEIPT')
            ->assertSee('CB 000042')
            ->assertSee('ORIGINAL')
            ->assertSee('Asante Seed Farms')
            ->assertSee('Seed certification fee')
            ->assertSee('1,250.50')
            ->assertSee('One thousand two hundred and fifty Ghana cedis and fifty pesewas only')
            ->assertSee('Cheque no. 204518')
            ->assertSee('9988776655')
            ->assertSee($this->admin->name)
            ->assertSee('data:image/png;base64,', false);

        $code = DB::table('receipts')->where('id', $id)->value('verification_code');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code);
        $page->assertSee($code);
    }

    public function test_every_print_after_the_first_is_marked_as_a_reprint(): void
    {
        $id = $this->issue()->json('receipt_id');
        $updated = DB::table('receipts')->where('id', $id)->value('updated_at');

        $this->postJson(route('admin.receipts.printed', $id))->assertOk()->assertJson(['print_count' => 1]);

        $this->get(route('admin.receipts.print', $id))->assertOk()
            ->assertSee('REPRINT · COPY 2')
            ->assertDontSee('>ORIGINAL<', false);
        $this->assertSame($updated, DB::table('receipts')->where('id', $id)->value('updated_at'));
    }

    public function test_an_incomplete_receipt_is_refused_without_using_a_number(): void
    {
        $this->issue(['account_code_id' => null, 'amount' => '0'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account_code_id', 'amount']);

        $this->assertSame(41, (int) DB::table('receipt_increments')->value('last_increment'));
        $this->assertFalse(DB::table('receipts')->where('payee', 'Asante Seed Farms')->exists());
    }

    public function test_the_qr_code_on_a_receipt_confirms_it_publicly_but_printing_needs_sign_in(): void
    {
        $id = $this->issue()->json('receipt_id');
        $this->get(route('admin.receipts.print', $id));
        $code = DB::table('receipts')->where('id', $id)->value('verification_code');

        auth()->logout();
        $this->get(route('advice.verify.show', strtolower(str_replace('-', '', $code))))->assertOk()
            ->assertSee('Genuine receipt from the Seed Production Division')
            ->assertSee('CB 000042')
            ->assertSee('ASANTE SEED FARMS')
            ->assertSee('1,250.50');

        $this->get(route('admin.receipts.print', $id))->assertRedirect(route('login'));
        $this->post(route('admin.receipts.printed', $id))->assertRedirect(route('login'));
    }
}
