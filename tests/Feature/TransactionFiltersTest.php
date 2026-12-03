<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TransactionFilters;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionFiltersTest extends TestCase
{
    use DatabaseTransactions;

    private $admin;
    private $bank;
    private $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::whereHas('role', function ($q) { $q->where('name', 'Admin'); })->firstOrFail();
        $this->bank = DB::table('banks')->insertGetId(['name' => 'Filter Bank ' . uniqid()]);
        $staff = DB::table('payees')->insertGetId(['name' => 'Staff Payee', 'type' => 'STAFF']);
        $company = DB::table('payees')->insertGetId(['name' => 'Company Payee', 'type' => 'COMPANY']);

        $rows = [
            ['status' => 'PENDING', 'amount' => 100, 'payee_id' => $staff, 'date' => '2026-11-05', 'is_online' => 'NO'],
            ['status' => 'PENDING', 'amount' => 2500, 'payee_id' => $company, 'date' => '2026-12-01', 'is_online' => 'YES', 'bank_id' => $this->bank],
            ['status' => 'COMPLETED', 'amount' => 900, 'payee_id' => $company, 'date' => '2026-12-02', 'is_online' => 'NO', 'bank_id' => $this->bank, 'isEstate' => 1],
            ['status' => 'CANCELLED', 'amount' => 50, 'payee_id' => $staff, 'date' => '2026-12-03', 'is_online' => 'NO'],
        ];
        foreach ($rows as $row) {
            $this->ids[] = DB::table('transactions')->insertGetId($row + ['user_id' => $this->admin->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** Ids of the test rows the table returns for these filters. */
    private function rows(array $filter): array
    {
        $json = $this->actingAs($this->admin)
            ->getJson(route('admin.transactions.index', ['draw' => 1, 'start' => 0, 'length' => 100, 'filter' => $filter]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->json('data');

        $ids = array_values(array_intersect($this->ids, array_column($json, 'id')));
        sort($ids);

        return $ids;
    }

    private function expect(array $indexes): array
    {
        return array_map(function ($i) { return $this->ids[$i]; }, $indexes);
    }

    public function test_table_rows_follow_each_kind_of_filter(): void
    {
        $this->assertSame($this->expect([0, 1, 2, 3]), $this->rows([]));
        $this->assertSame($this->expect([0, 1, 3]), $this->rows(['status' => ['PENDING', 'CANCELLED']]));
        $this->assertSame($this->expect([1, 2]), $this->rows(['bank_id' => (string) $this->bank]));
        $this->assertSame($this->expect([1, 2]), $this->rows(['payee_type' => 'COMPANY']));
        $this->assertSame($this->expect([1]), $this->rows(['payment' => 'online']));
        $this->assertSame($this->expect([2]), $this->rows(['estate' => 'yes']));
        $this->assertSame($this->expect([1, 2, 3]), $this->rows(['cheque_from' => '2026-12-01']));
        $this->assertSame($this->expect([0, 2]), $this->rows(['amount_min' => '100', 'amount_max' => '1000']));
        // Filters combine: pending AND company AND from 1 Dec.
        $this->assertSame($this->expect([1]), $this->rows(['status' => ['PENDING'], 'payee_type' => 'COMPANY', 'cheque_from' => '2026-12-01']));
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        $f = TransactionFilters::normalise([
            'status' => ['PENDING', 'DROP TABLE'], 'bank_id' => '1 OR 1=1', 'payment' => 'cash',
            'cheque_from' => '2026-13-45', 'amount_min' => '-5', 'amount_max' => 'abc', 'unknown' => 'x',
        ]);

        $this->assertSame(['status' => ['PENDING']], $f);
        $this->assertSame(['amount_min' => 10.0, 'amount_max' => 500.0], TransactionFilters::normalise(['amount_min' => '500', 'amount_max' => '10']));
    }
}
