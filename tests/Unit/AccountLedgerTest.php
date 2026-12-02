<?php

namespace Tests\Unit;

use App\Services\AccountLedger;
use PHPUnit\Framework\TestCase;

class AccountLedgerTest extends TestCase
{
    private const ALL = ['INTEREST' => true, 'CHARGES' => true, 'RECEIPTS' => true];

    private function entries(array $list): array
    {
        return array_map(function ($e) {
            return ['trans_type' => $e[0], 'amount' => $e[1]];
        }, $list);
    }

    private function balances(array $rows): array
    {
        return array_map(function ($r) {
            return [$r['prev'], $r['current']];
        }, $rows);
    }

    private function closing(array $entries, array $included): int
    {
        $rows = AccountLedger::replay($entries, $included);

        return $rows[count($rows) - 1]['current'];
    }

    public function test_credits_and_debits_build_a_running_balance()
    {
        $rows = AccountLedger::replay($this->entries([
            ['INITIAL DEPOSIT', '1000.00'],
            ['RECEIPTS', '250.10'],
            ['INTEREST', '12.35'],
            ['CHARGES', '5.20'],
            ['ADVICE_PAYMENTS', '300.00'],
            ['TRANSFER_DEBIT', '100.00'],
            ['FUNDS_TRANSFER', '40.00'],
        ]), self::ALL);

        $this->assertSame([
            [0, 100000], [100000, 125010], [125010, 126245], [126245, 125725],
            [125725, 95725], [95725, 85725], [85725, 89725],
        ], $this->balances($rows));
    }

    public function test_a_debit_on_an_empty_account_goes_negative()
    {
        // The old code recorded a first-ever charge or payment as a positive balance.
        $rows = AccountLedger::replay($this->entries([['CHARGES', '15.00']]), self::ALL);

        $this->assertSame([[0, -1500]], $this->balances($rows));
    }

    public function test_excluded_types_are_recorded_but_do_not_move_the_balance()
    {
        $rows = AccountLedger::replay($this->entries([
            ['INITIAL DEPOSIT', '1000.00'],
            ['INTEREST', '12.35'],
            ['CHARGES', '5.20'],
            ['RECEIPTS', '250.00'],
            ['ADVICE_PAYMENTS', '300.00'],
        ]), ['INTEREST' => false, 'CHARGES' => false, 'RECEIPTS' => false]);

        $this->assertSame([[0, 100000], [100000, 100000], [100000, 100000], [100000, 100000], [100000, 70000]], $this->balances($rows));
        $this->assertSame([true, false, false, false, true], array_column($rows, 'counted'));
        $this->assertSame([0, 0, 0], array_column(array_slice($rows, 1, 3), 'delta'));
    }

    public function test_each_type_is_configurable_independently()
    {
        $entries = $this->entries([['INTEREST', '10.00'], ['CHARGES', '3.00'], ['RECEIPTS', '50.00']]);

        $this->assertSame(4700, $this->closing($entries, ['INTEREST' => false, 'CHARGES' => true, 'RECEIPTS' => true]));
        $this->assertSame(6000, $this->closing($entries, ['INTEREST' => true, 'CHARGES' => false, 'RECEIPTS' => true]));
        $this->assertSame(700, $this->closing($entries, ['INTEREST' => true, 'CHARGES' => true, 'RECEIPTS' => false]));
    }

    public function test_initial_deposit_sets_the_balance_and_keeps_the_true_previous_balance()
    {
        $rows = AccountLedger::replay($this->entries([
            ['RECEIPTS', '200.00'],
            ['INITIAL DEPOSIT', '5000.00'],
            ['CHARGES', '1.00'],
        ]), self::ALL);

        // The old code stored prev_balance = amount for an initial deposit, hiding the 200.00 before it.
        $this->assertSame([[0, 20000], [20000, 500000], [500000, 499900]], $this->balances($rows));
        $this->assertSame(480000, $rows[1]['delta']);
    }

    public function test_amounts_are_summed_exactly()
    {
        $entries = $this->entries(array_fill(0, 10, ['RECEIPTS', '0.10']));
        $entries[] = ['trans_type' => 'RECEIPTS', 'amount' => 0.2];

        $this->assertSame(120, $this->closing($entries, self::ALL));
    }
}
