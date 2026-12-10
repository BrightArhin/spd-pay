<?php

namespace App\Support;

use App\Models\Admin\Advice;
use App\Models\Admin\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Role-aware sidebar definition. Each item lists the roles that may see it;
 * Admin sees everything (the role middleware lets Admin through every gate).
 */
class Navigation
{
    public const ADMIN = 'Admin';
    public const CHIEF_CASHIER = 'Chief Cashier';
    public const FRONT_DESK = 'Front Desk Cashier';
    public const CASH_BOOK = 'Cash Book Cashier';
    public const PETTY_CASHIER = 'Petty Cashier';

    /** The finance approver role exists under two names in existing data and code. */
    public const FINANCE_APPROVERS = ['Deputy Director Finance', 'Accounts Manager'];

    public static function isFinanceApprover(?string $role): bool
    {
        return in_array($role, self::FINANCE_APPROVERS, true);
    }

    /** The Admin and the Front Desk Cashier keep the banks: branches, accounts, contacts and formats. */
    public static function keepsBanks(?string $role): bool
    {
        return in_array($role, [self::ADMIN, self::FRONT_DESK], true);
    }

    /**
     * Sections visible to the given user, with hrefs, active state and badges resolved.
     */
    public static function for(?User $user): array
    {
        $role = optional(optional($user)->role)->name;
        if (!$role) {
            return [];
        }

        $sections = [];
        foreach (self::definition() as $section) {
            $items = self::resolveItems($section['items'], $role);
            if ($items) {
                $sections[] = ['title' => $section['title'], 'items' => $items];
            }
        }

        return $sections;
    }

    private static function definition(): array
    {
        $finance = self::FINANCE_APPROVERS;

        return [
            [
                'title' => null,
                'items' => [
                    ['label' => 'Dashboard', 'icon' => 'space_dashboard', 'route' => 'home',
                     'match' => ['admin/dashboard']],
                ],
            ],
            [
                'title' => 'Payments',
                'items' => [
                    ['label' => 'Transactions', 'icon' => 'receipt_long', 'route' => 'admin.transactions.index',
                     'roles' => [self::CHIEF_CASHIER, self::FRONT_DESK, self::CASH_BOOK]],
                    ['label' => 'Pending transactions', 'icon' => 'hourglass_top', 'route' => 'admin.transactions.pending',
                     'roles' => [self::CHIEF_CASHIER], 'match' => ['admin/getTransactionDetails*'],
                     'badge' => function () { return Transaction::whereStatus('PENDING')->count(); }],
                    ['label' => 'Awaiting completion', 'icon' => 'task_alt', 'route' => 'admin.transactions.complete',
                     'roles' => [self::FRONT_DESK], 'match' => ['admin/complete_transDetails*'],
                     'badge' => function () { return Transaction::whereStatus('BANK_DETAILS_ADDED')->count(); }],
                    ['label' => 'Generate bank advice', 'icon' => 'description', 'route' => 'admin.bank.index',
                     'roles' => [self::FRONT_DESK]],
                    ['label' => 'Cheque collection', 'icon' => 'payments', 'route' => 'admin.chequeRecievals.index',
                     'roles' => [self::CHIEF_CASHIER, self::FRONT_DESK]],
                    ['label' => 'Payees', 'icon' => 'groups', 'route' => 'admin.payees.index',
                     'roles' => [self::FRONT_DESK]],
                ],
            ],
            [
                'title' => 'Approvals',
                'items' => [
                    ['label' => 'Chief Cashier sign-off', 'icon' => 'draw', 'route' => 'admin.approve.getCCPenApprovals',
                     'roles' => [self::CHIEF_CASHIER], 'match' => ['admin/genPenCCAdviceForApproval*'],
                     'badge' => function () { return Advice::whereStatus('PENDING')->count(); }],
                    ['label' => 'Finance sign-off', 'icon' => 'approval', 'route' => 'admin.approve.getDDFApprovals',
                     'roles' => array_merge([self::CHIEF_CASHIER], $finance), 'match' => ['admin/genAdviceForApproval*'],
                     'badge' => function () { return Advice::whereStatus('CASHIER_SIGNED')->count(); }],
                    ['label' => 'Ready to send', 'icon' => 'outgoing_mail', 'route' => 'admin.approve.getCCApprovals',
                     'roles' => [self::CHIEF_CASHIER], 'match' => ['admin/genCCAdviceForApproval*'],
                     'badge' => function () { return Advice::whereStatus('FINANCE_SIGNED')->count(); }],
                ],
            ],
            [
                'title' => 'Receipts',
                'items' => [
                    ['label' => 'Receipts', 'icon' => 'receipt', 'route' => 'admin.receipts.index',
                     'roles' => [self::FRONT_DESK, self::PETTY_CASHIER]],
                ],
            ],
            [
                'title' => 'Reports',
                'items' => [
                    ['label' => 'Advice register', 'icon' => 'inventory_2', 'route' => 'admin.advice.index'],
                    ['label' => 'Reports', 'icon' => 'summarize', 'route' => 'admin.reports.index', 'match' => ['admin/reports*']],
                    ['label' => 'Account balances', 'icon' => 'account_balance_wallet', 'route' => 'admin.accountBalances.index',
                     'roles' => [self::CHIEF_CASHIER, self::FRONT_DESK, self::CASH_BOOK]],
                ],
            ],
            [
                'title' => 'Setup',
                'items' => [
                    // Lists that are set up once and rarely touched, kept out of the daily work above.
                    ['label' => 'Codes and numbering', 'icon' => 'pin', 'roles' => [self::FRONT_DESK, self::PETTY_CASHIER], 'children' => [
                        ['label' => 'Receipt codes', 'route' => 'admin.receiptCodes.index', 'roles' => [self::FRONT_DESK, self::PETTY_CASHIER]],
                        ['label' => 'Receipt numbering', 'route' => 'admin.receiptIncrements.index', 'roles' => [self::FRONT_DESK, self::PETTY_CASHIER]],
                        ['label' => 'PV numbers', 'route' => 'admin.pVNumbers.index', 'roles' => [self::FRONT_DESK]],
                    ]],
                    // The Front Desk Cashier keeps the banks; advice settings (sending PINs) stay with the Admin.
                    ['label' => 'Banks', 'icon' => 'account_balance', 'roles' => [self::FRONT_DESK], 'children' => [
                        ['label' => 'Banks & branches', 'route' => 'admin.banks.index', 'match' => ['admin/banks/*', 'admin/branches*', 'admin/bankBranches*']],
                        ['label' => 'Bank accounts', 'route' => 'admin.bankAccounts.index'],
                        ['label' => 'Bank contacts', 'route' => 'admin.contacts.index'],
                        ['label' => 'Reference formats', 'route' => 'admin.references.index'],
                        ['label' => 'Advice settings', 'route' => 'admin.adviceSettings.edit', 'roles' => []],
                    ]],
                    ['label' => 'Accounting', 'icon' => 'calculate', 'roles' => [], 'children' => [
                        ['label' => 'Account types', 'route' => 'admin.accountTypes.index'],
                        ['label' => 'Account subs', 'route' => 'admin.accountSubs.index'],
                        ['label' => 'Financial years', 'route' => 'admin.financialYears.index'],
                        ['label' => 'Balance settings', 'route' => 'admin.balanceSettings.edit'],
                    ]],
                    ['label' => 'Access', 'icon' => 'admin_panel_settings', 'roles' => [], 'children' => [
                        ['label' => 'Users', 'route' => 'admin.users.index'],
                        ['label' => 'Roles', 'route' => 'admin.roles.index'],
                        ['label' => 'Signatures', 'route' => 'admin.signatures.index'],
                        ['label' => 'Audit trail', 'url' => 'audits'],
                    ]],
                ],
            ],
            [
                'title' => 'Help',
                'items' => [
                    ['label' => 'User guide', 'icon' => 'menu_book', 'route' => 'guide'],
                ],
            ],
        ];
    }

    private static function resolveItems(array $items, string $role): array
    {
        $resolved = [];
        foreach ($items as $item) {
            // 'roles' omitted = every signed-in user; [] = Admin only.
            $roles = $item['roles'] ?? null;
            if ($roles !== null && $role !== self::ADMIN && !in_array($role, $roles, true)) {
                continue;
            }

            if (!empty($item['children'])) {
                $children = self::resolveItems($item['children'], $role);
                if (!$children) {
                    continue;
                }
                $resolved[] = [
                    'label' => $item['label'],
                    'icon' => $item['icon'] ?? null,
                    'children' => $children,
                    'active' => collect($children)->contains('active', true),
                    'badge' => null,
                ];
                continue;
            }

            if (isset($item['route']) && !Route::has($item['route'])) {
                continue;
            }

            $href = isset($item['route']) ? route($item['route']) : url($item['url']);
            $path = trim(parse_url($href, PHP_URL_PATH) ?: '/', '/');
            $patterns = array_merge([$path, $path . '/*'], $item['match'] ?? []);

            $badge = isset($item['badge']) ? (int) call_user_func($item['badge']) : null;

            $resolved[] = [
                'label' => $item['label'],
                'icon' => $item['icon'] ?? null,
                'href' => $href,
                'active' => request()->is(...$patterns),
                'badge' => $badge ?: null,
            ];
        }

        return $resolved;
    }
}
