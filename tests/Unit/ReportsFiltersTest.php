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

    public function test_search_text_is_trimmed_collapsed_and_capped(): void
    {
        $this->assertSame('kwame asante', Reports::filters(['q' => "  kwame \t  asante "], 'payments')['q']);
        $this->assertSame(100, mb_strlen(Reports::filters(['q' => str_repeat('a', 150)], 'payments')['q']));
        $this->assertSame('', Reports::filters(['q' => ['x']], 'payments')['q']);
    }

    public function test_search_matches_every_word_against_displayed_and_raw_values(): void
    {
        $columns = ['day' => ['Date', 'date'], 'payee' => ['Payee', 'text'], 'status' => ['Status', 'status'], 'amount' => ['Amount', 'money']];
        $rows = collect([
            ['day' => '2026-12-02', 'payee' => 'Kwame Asante Farms', 'status' => 'ADVICE_SENT', 'amount' => 1250050],
            ['day' => '2026-11-15', 'payee' => 'Ama Serwaa Ltd', 'status' => 'PENDING', 'amount' => 99900],
        ]);
        $payees = function ($q) use ($rows, $columns) { return Reports::search($rows, $q, $columns)->pluck('payee')->all(); };

        $this->assertSame(['Kwame Asante Farms', 'Ama Serwaa Ltd'], $payees(''));
        $this->assertSame(['Kwame Asante Farms'], $payees('asante KWAME'));
        $this->assertSame([], $payees('kwame serwaa'));
        $this->assertSame(['Kwame Asante Farms'], $payees('12,500.50'));
        $this->assertSame(['Kwame Asante Farms'], $payees('12500.50'));
        $this->assertSame(['Ama Serwaa Ltd'], $payees('15 nov'));
        $this->assertSame(['Kwame Asante Farms'], $payees('advice sent'));
    }
}
