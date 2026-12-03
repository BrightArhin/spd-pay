<?php

namespace App\Support;

/**
 * Contents of the in-app user guide. Each topic's text lives in resources/views/guide/topics/{id}.blade.php.
 * 'roles' says who does the job (null = everyone); it drives the "Your jobs" list for the signed-in user.
 */
class Guide
{
    public const FRONT_DESK = 'Front Desk Cashier';
    public const CHIEF_CASHIER = 'Chief Cashier';
    public const FINANCE = 'Deputy Director Finance';
    public const ADMIN = 'Admin';

    public static function chapters(): array
    {
        return [
            'start' => ['title' => 'Getting started', 'icon' => 'waving_hand', 'topics' => [
                'signing-in' => ['Signing in and out', null],
                'finding-your-way' => ['Finding your way around', null],
                'who-does-what' => ['Who does what', null],
            ]],
            'payments' => ['title' => 'Paying a payee', 'icon' => 'payments', 'topics' => [
                'payment-journey' => ['The journey of a payment', null],
                'record-payment' => ['Recording a new payment', [self::FRONT_DESK]],
                'payees' => ['Adding and finding payees', [self::FRONT_DESK]],
                'allocate-bank' => ['Choosing the bank account', [self::CHIEF_CASHIER]],
                'complete-cheque' => ['Adding the cheque number and PV', [self::FRONT_DESK]],
                'generate-advice' => ['Preparing the bank advice', [self::FRONT_DESK]],
                'sign-advice' => ['Signing the bank advice', [self::CHIEF_CASHIER, self::FINANCE]],
                'send-advice' => ['Sending the advice and alerting payees', [self::CHIEF_CASHIER]],
                'cheque-collection' => ['When a payee collects a cheque', [self::FRONT_DESK, self::CHIEF_CASHIER]],
                'online-payments' => ['Online (bank transfer) payments', [self::FRONT_DESK, self::CHIEF_CASHIER]],
                'find-payments' => ['Finding a payment and what its status means', null],
                'change-payment' => ['Correcting or cancelling a payment', [self::FRONT_DESK, self::CHIEF_CASHIER]],
            ]],
            'receipts' => ['title' => 'Money received', 'icon' => 'receipt', 'topics' => [
                'receipts' => ['Writing a receipt', [self::FRONT_DESK, 'Petty Cashier']],
                'receipt-setup' => ['Receipt codes and receipt numbers', [self::FRONT_DESK, 'Petty Cashier']],
            ]],
            'balances' => ['title' => 'Bank balances', 'icon' => 'account_balance_wallet', 'topics' => [
                'account-balances' => ['Keeping bank balances up to date', [self::CHIEF_CASHIER, self::FRONT_DESK, 'Cash Book Cashier']],
                'balance-settings' => ['Choosing what counts in a balance', [self::ADMIN]],
            ]],
            'reports' => ['title' => 'Reports and figures', 'icon' => 'summarize', 'topics' => [
                'dashboard' => ['Your dashboard', null],
                'reports' => ['Running a report', null],
                'advice-register' => ['The advice register', null],
            ]],
            'admin' => ['title' => 'For the administrator', 'icon' => 'admin_panel_settings', 'topics' => [
                'bank-setup' => ['Setting up banks, branches and accounts', [self::ADMIN]],
                'advice-settings' => ['Wording on the bank advice', [self::ADMIN]],
                'accounting-setup' => ['Account types and financial years', [self::ADMIN]],
                'users' => ['Adding people and choosing their role', [self::ADMIN]],
                'signatures' => ['Signatures', [self::ADMIN, self::CHIEF_CASHIER, self::FINANCE]],
                'audit-trail' => ['Checking who changed what', [self::ADMIN]],
            ]],
            'help' => ['title' => 'When something goes wrong', 'icon' => 'support', 'topics' => [
                'problems' => ['Common problems and what to do', null],
            ]],
        ];
    }

    /** Topic ids for the signed-in role's day-to-day jobs, in the order they're usually done. */
    public static function jobsFor(?string $role): array
    {
        if ($role === 'Accounts Manager') {
            $role = self::FINANCE;
        }
        $jobs = [];
        foreach (self::chapters() as $chapter) {
            foreach ($chapter['topics'] as $id => [$title, $roles]) {
                if ($roles !== null && ($role === self::ADMIN ? in_array(self::ADMIN, $roles, true) : in_array($role, $roles, true))) {
                    $jobs[$id] = $title;
                }
            }
        }

        return $jobs;
    }
}
