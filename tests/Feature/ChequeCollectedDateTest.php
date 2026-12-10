<?php

namespace Tests\Feature;

use App\Models\Admin\ChequeRecieval;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The date a cheque was collected was never saved: the model did not allow it, so every
 * collection got the column's default, which was fixed to the day the table was created
 * (22 July 2021). Payment pages showed that date as "Collected on".
 */
class ChequeCollectedDateTest extends TestCase
{
    use DatabaseTransactions;

    private $frontDesk;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        Carbon::setTestNow('2026-12-08 10:30:00');
        $this->frontDesk = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function row(string $table, array $values): int
    {
        return DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]);
    }

    private function awaitingCollection(): string
    {
        $payee = $this->row('payees', ['name' => 'Test Payee', 'type' => 'COMPANY', 'phone_number' => '0244000000']);
        $code = 'TST/27/' . random_int(100000, 999999);
        $this->row('transactions', ['payee_id' => $payee, 'amount' => 50, 'status' => 'ADVICE_SENT', 'user_id' => $this->frontDesk->id,
            'is_online' => 'NO', 'transcode' => $code, 'cheque_no' => '000777']);

        return $code;
    }

    public function test_a_cheque_collected_by_the_payee_is_dated_today(): void
    {
        $code = $this->awaitingCollection();

        $this->actingAs($this->frontDesk)->post(route('admin.chequeRecievals.store'), ['transcode' => $code, 'question' => 'on'])
            ->assertRedirect(route('admin.chequeRecievals.index'));

        $this->assertSame('2026-12-08', substr((string) DB::table('cheque_recievals')->where('transcode', $code)->value('date_received'), 0, 10));
        $this->assertSame('COMPLETED', DB::table('transactions')->where('transcode', $code)->value('status'));
    }

    public function test_a_cheque_collected_by_someone_else_is_dated_today(): void
    {
        $code = $this->awaitingCollection();

        $this->actingAs($this->frontDesk)->post(route('admin.chequeRecievals.store'), [
            'transcode' => $code, 'recipient_name' => 'Ama Mensah', 'phone_number' => '0244111111',
        ])->assertRedirect(route('admin.chequeRecievals.index'));

        $this->assertSame('2026-12-08', substr((string) DB::table('cheque_recievals')->where('transcode', $code)->value('date_received'), 0, 10));
    }

    public function test_the_payment_page_shows_the_day_it_was_collected(): void
    {
        $code = $this->awaitingCollection();
        $this->actingAs($this->frontDesk)->post(route('admin.chequeRecievals.store'), ['transcode' => $code, 'question' => 'on']);
        $id = DB::table('transactions')->where('transcode', $code)->value('id');

        $this->actingAs($this->frontDesk)->get(route('admin.transactions.show', $id))->assertOk()
            ->assertSee('08 Dec 2026')->assertDontSee('22 Jul 2021');
    }

    public function test_dates_saved_with_the_old_default_are_set_to_the_day_the_collection_was_recorded(): void
    {
        $wrong = $this->row('cheque_recievals', ['recipient_name' => 'A', 'receipt_number' => '', 'transcode' => 'TST/FIX/' . uniqid(),
            'date_received' => '2021-07-22', 'created_at' => '2025-03-14 09:12:00', 'updated_at' => '2025-03-14 09:12:00']);
        // Genuinely collected on that day: left alone.
        $genuine = $this->row('cheque_recievals', ['recipient_name' => 'B', 'receipt_number' => '', 'transcode' => 'TST/FIX/' . uniqid(),
            'date_received' => '2021-07-22', 'created_at' => '2021-07-22 15:00:00', 'updated_at' => '2021-07-22 15:00:00']);
        // Already right: left alone.
        $right = $this->row('cheque_recievals', ['recipient_name' => 'C', 'receipt_number' => '', 'transcode' => 'TST/FIX/' . uniqid(),
            'date_received' => '2026-12-01', 'created_at' => '2026-12-01 11:00:00', 'updated_at' => '2026-12-01 11:00:00']);

        $fixed = ChequeRecieval::repairDefaultDates();

        $this->assertGreaterThanOrEqual(1, $fixed);
        $this->assertSame('2025-03-14', substr((string) DB::table('cheque_recievals')->where('id', $wrong)->value('date_received'), 0, 10));
        $this->assertSame('2021-07-22', substr((string) DB::table('cheque_recievals')->where('id', $genuine)->value('date_received'), 0, 10));
        $this->assertSame('2026-12-01', substr((string) DB::table('cheque_recievals')->where('id', $right)->value('date_received'), 0, 10));
        $this->assertSame('2025-03-14 09:12:00', (string) DB::table('cheque_recievals')->where('id', $wrong)->value('updated_at'), 'Repairing is not an edit');

        $this->assertSame(0, ChequeRecieval::repairDefaultDates(), 'Safe to run again');
    }
}
