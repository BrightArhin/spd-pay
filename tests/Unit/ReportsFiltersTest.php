<?php

namespace Tests\Unit;

use App\Support\Reports;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class ReportsFiltersTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_first_visit_defaults_to_this_month(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');

        $f = Reports::filters([], 'payments');

        $this->assertSame('2026-12-01', $f['from']);
        $this->assertSame('2026-12-15', $f['to']);
        $this->assertSame('paid', $f['status']);
        $this->assertSame('detail', $f['group']);
    }

    public function test_empty_period_means_all_time(): void
    {
        $f = Reports::filters(['from' => '', 'to' => ''], 'receipts');

        $this->assertNull($f['from']);
        $this->assertNull($f['to']);
    }

    public function test_reversed_dates_are_swapped(): void
    {
        $f = Reports::filters(['from' => '2026-12-31', 'to' => '2026-01-01'], 'payments');

        $this->assertSame('2026-01-01', $f['from']);
        $this->assertSame('2026-12-31', $f['to']);
    }

    public function test_invalid_values_fall_back_instead_of_failing(): void
    {
        $f = Reports::filters([
            'from' => 'not a date', 'bank' => ['1'], 'account' => '12abc',
            'status' => 'everything', 'group' => 'payee',
        ], 'receipts');

        $this->assertNull($f['from']);
        $this->assertNull($f['bank']);
        $this->assertNull($f['account']);
        $this->assertSame('paid', $f['status']);
        // "By payee" exists for payments only.
        $this->assertSame('detail', $f['group']);
    }
}
