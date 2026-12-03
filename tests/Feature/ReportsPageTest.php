<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use DatabaseTransactions;

    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();

        $payee = DB::table('payees')->insertGetId(['name' => 'Routine Supplier', 'type' => 'COMPANY']);
        $special = DB::table('payees')->insertGetId(['name' => 'Zebrafinch Seeds', 'type' => 'COMPANY']);
        for ($i = 1; $i <= 30; $i++) {
            DB::table('transactions')->insert(['payee_id' => $i === 30 ? $special : $payee, 'amount' => $i === 30 ? 777 : 10,
                'user_id' => $this->admin->id, 'is_online' => 'NO', 'status' => 'COMPLETED', 'date' => '2026-12-01',
                'created_at' => '2026-12-01 09:00:00', 'updated_at' => '2026-12-01 09:00:00']);
        }
    }

    private function report(array $query)
    {
        return $this->actingAs($this->admin)
            ->get(route('admin.reports.index', $query + ['type' => 'payments', 'from' => '2026-12-01', 'to' => '2026-12-01']))
            ->assertOk();
    }

    public function test_results_are_paginated_but_totals_cover_every_row(): void
    {
        $page = $this->report(['page' => 2]);

        $this->assertCount(5, $page->viewData('rows'));
        $this->assertSame(30, $page->viewData('paginator')->total());
        $this->assertSame((29 * 10 + 777) * 100, $page->viewData('report')['totals']['amount']);

        $this->assertCount(30, $this->report(['print' => 1])->viewData('rows'));
        $this->assertCount(30, $this->report(['per_page' => 50])->viewData('rows'));
        // An unknown page size falls back to the default; a page past the end shows the last page.
        $this->assertCount(25, $this->report(['per_page' => 7])->viewData('rows'));
        $this->assertSame(2, $this->report(['page' => 99])->viewData('paginator')->currentPage());
    }

    public function test_search_narrows_rows_and_totals(): void
    {
        $page = $this->report(['q' => 'zebrafinch']);

        $this->assertSame(1, $page->viewData('report')['count']);
        $this->assertSame(77700, $page->viewData('report')['totals']['amount']);
        $page->assertSee('Matching “zebrafinch”', false);

        $this->report(['q' => 'nobody-by-this-name'])->assertSee('No rows match');
    }
}
