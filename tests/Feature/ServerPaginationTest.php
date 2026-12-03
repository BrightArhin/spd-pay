<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Every list pages and searches on the server instead of sending all rows to the browser. */
class ServerPaginationTest extends TestCase
{
    use DatabaseTransactions;

    private const DATATABLE_PAGES = [
        'admin/banks', 'admin/payees', 'admin/transactions', 'admin/bankBranches', 'admin/users', 'admin/branches',
        'admin/bankAccounts', 'admin/chequeRecievals', 'admin/advice', 'admin/roles', 'admin/accountTypes', 'admin/contacts',
        'admin/financialYears', 'admin/references', 'admin/pVNumbers', 'admin/accountSubs', 'admin/accountBalances',
        'admin/receiptCodes', 'admin/receipts', 'admin/receiptIncrements',
    ];

    private function user(string $role): User
    {
        return User::whereHas('role', function ($q) use ($role) { $q->where('name', $role); })->firstOrFail();
    }

    private function transactions(string $status, int $count, string $specialPayee): void
    {
        $payee = DB::table('payees')->insertGetId(['name' => 'Routine Payee', 'type' => 'COMPANY']);
        $special = DB::table('payees')->insertGetId(['name' => $specialPayee, 'type' => 'COMPANY']);
        for ($i = 1; $i <= $count; $i++) {
            DB::table('transactions')->insert(['payee_id' => $i === $count ? $special : $payee, 'amount' => 100 + $i, 'status' => $status,
                'user_id' => $this->user('Admin')->id, 'is_online' => 'NO', 'created_at' => now()->addSeconds($i), 'updated_at' => now()]);
        }
    }

    public function test_every_datatable_returns_only_the_requested_page(): void
    {
        foreach (['Alpha Payee', 'Beta Payee', 'Gamma Payee'] as $name) {
            DB::table('payees')->insert(['name' => $name, 'type' => 'STAFF']);
        }
        $admin = $this->user('Admin');

        foreach (self::DATATABLE_PAGES as $uri) {
            $json = $this->actingAs($admin)
                ->getJson('/' . $uri . '?draw=1&start=0&length=2', ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()
                ->json();
            $this->assertArrayHasKey('recordsTotal', $json, $uri);
            $this->assertLessThanOrEqual(2, count($json['data']), "$uri sent more rows than requested");
        }

        $payees = $this->actingAs($admin)->getJson('/admin/payees?draw=1&start=0&length=2', ['X-Requested-With' => 'XMLHttpRequest'])->json();
        $this->assertCount(2, $payees['data']);
        $this->assertGreaterThanOrEqual(3, $payees['recordsTotal']);
    }

    public function test_pending_transactions_are_paginated_and_searched_on_the_server(): void
    {
        $base = DB::table('transactions')->where('status', 'PENDING')->count();
        $this->transactions('PENDING', 30, 'Zebrafinch Seeds');
        $cashier = $this->user('Chief Cashier');
        $total = $base + 30;

        $page = $this->actingAs($cashier)->get(route('admin.transactions.pending'))->assertOk();
        $this->assertCount(25, $page->viewData('transactions'));
        $this->assertSame($total, $page->viewData('transactions')->total());

        $last = (int) ceil($total / 25);
        $lastPage = $this->actingAs($cashier)->get(route('admin.transactions.pending', ['page' => $last]))->viewData('transactions');
        $this->assertCount($total - 25 * ($last - 1), $lastPage);
        // A page past the end shows the last page rather than an empty one.
        $this->assertSame($last, $this->actingAs($cashier)->get(route('admin.transactions.pending', ['page' => $last + 5]))->viewData('transactions')->currentPage());

        $found = $this->actingAs($cashier)->get(route('admin.transactions.pending', ['q' => 'zebrafinch']))->assertOk();
        $this->assertSame(1, $found->viewData('transactions')->total());
        $found->assertSee('ZEBRAFINCH SEEDS');

        $this->actingAs($cashier)->get(route('admin.transactions.pending', ['q' => 'nobody-at-all']))
            ->assertSee('No pending transactions match');
    }

    public function test_awaiting_completion_and_advice_queues_are_paginated(): void
    {
        $base = DB::table('transactions')->where('status', 'BANK_DETAILS_ADDED')->count();
        $this->transactions('BANK_DETAILS_ADDED', 27, 'Quokka Farms');
        $page = $this->actingAs($this->user('Admin'))->get(route('admin.transactions.complete'))->assertOk();
        $this->assertSame($base + 27, $page->viewData('transactions')->total());
        $this->assertCount(25, $page->viewData('transactions'));
        $this->assertSame(1, $this->actingAs($this->user('Admin'))->get(route('admin.transactions.complete', ['q' => 'quokka']))->viewData('transactions')->total());

        $bank = DB::table('banks')->insertGetId(['name' => 'Queue Bank']);
        $branch = DB::table('branches')->insertGetId(['name' => 'Queue Branch']);
        $account = DB::table('bank_accounts')->insertGetId(['bank_id' => $bank, 'branch_id' => $branch, 'account_number' => '555']);
        for ($i = 1; $i <= 26; $i++) {
            DB::table('advices')->insert(['reference' => 'QUEUE/' . $i, 'bank_id' => $bank, 'bank_account_id' => $account, 'branch_id' => $branch,
                'from_date' => '2026-12-01', 'to_date' => '2026-12-01', 'status' => 'PENDING', 'is_online' => $i === 26 ? 'YES' : 'NO', 'created_at' => now()]);
        }
        $cashier = $this->user('Chief Cashier');
        $queue = $this->actingAs($cashier)->get(route('admin.approve.getCCPenApprovals'))->assertOk();
        $this->assertCount(25, $queue->viewData('advices'));
        $this->assertSame(1, $this->actingAs($cashier)->get(route('admin.approve.getCCPenApprovals', ['q' => 'QUEUE/26']))->viewData('advices')->total());
        $this->assertSame(1, $this->actingAs($cashier)->get(route('admin.approve.getCCPenApprovals', ['q' => 'online']))->viewData('advices')->total());
    }

    public function test_signatures_page_is_paginated_with_signers_first(): void
    {
        $page = $this->actingAs($this->user('Admin'))->get(route('admin.signatures.index'))->assertOk();
        $users = $page->viewData('users');
        $this->assertSame('Chief Cashier', optional($users->first()->role)->name);

        $this->assertSame(1, $this->actingAs($this->user('Admin'))->get(route('admin.signatures.index', ['q' => 'deputy']))->viewData('users')->total());
    }
}
