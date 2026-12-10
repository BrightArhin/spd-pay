<?php

namespace App\Support;

use App\Models\User;

/**
 * The welcome tour shown the first time someone reaches their dashboard (js/spd-tour.js).
 * Steps point at menu items by their link, and only include pages this user can open,
 * so every role gets a tour of exactly what they can do.
 *
 * Step: title, text, target (CSS selector or null for a centred card), optional
 * (skip the step when the target isn't on the page), guide (anchor in the user guide).
 */
class Tour
{
    /** Menu label => [title, text, guide anchor], per role, in the order the work is done. */
    private const MENU_STEPS = [
        Navigation::FRONT_DESK => [
            'Transactions' => ['Record payments here', 'Every payment starts in Transactions. Click New transaction, fill in the voucher details and pick the payee. Use Filters to find any payment later.', 'record-payment'],
            'Payees' => ['Your payees', 'Everyone SPD pays is listed here. SPD PAY warns you if a new payee looks like someone already in the list.', 'payees'],
            'Awaiting completion' => ['Add cheque numbers', 'When the Chief Cashier has chosen the bank account, the payment comes here. Add the cheque number and date, then generate the PV.', 'complete-cheque'],
            'Generate bank advice' => ['Prepare the bank advice', 'Put payments that are ready onto a bank advice letter and send it to the Chief Cashier to sign.', 'generate-advice'],
            'Cheque collection' => ['Record collected cheques', 'When a payee picks up their cheque, record it here using the PV number. The payment is then complete.', 'cheque-collection'],
            'Receipts' => ['Write receipts', 'Record money SPD receives and print the official receipt. Receipt numbers are given automatically.', 'receipts'],
        ],
        Navigation::CHIEF_CASHIER => [
            'Pending transactions' => ['Choose the bank account', 'New payments wait here for you. Open one, or tick several and click Allocate selected, to choose the bank account that will pay.', 'allocate-bank'],
            'Chief Cashier sign-off' => ['Sign bank advice', 'Bank advice prepared by the Front Desk waits here for your signature. Check it and click Approve.', 'sign-advice'],
            'Finance sign-off' => ['Waiting for Finance', 'After you sign, the advice waits here for the Deputy Director Finance.', 'sign-advice'],
            'Ready to send' => ['Send to the bank', 'Fully signed advice comes back to you here. Email it to the bank, then send text messages to the payees.', 'send-advice'],
            'Cheque collection' => ['Record collected cheques', 'When a payee picks up their cheque, record it here. The payment is then complete.', 'cheque-collection'],
            'Account balances' => ['Keep balances up to date', 'Add opening balances, interest and bank charges here. Receipts and advice payments are added for you.', 'account-balances'],
        ],
        'Deputy Director Finance' => [
            'Finance sign-off' => ['Your signature is needed here', 'Bank advice signed by the Chief Cashier waits here. Open it, check it and click Approve to add your signature.', 'sign-advice'],
            'Advice register' => ['Every bank advice', 'See every bank advice ever prepared and how far it has got.', 'advice-register'],
        ],
        Navigation::CASH_BOOK => [
            'Transactions' => ['All payments', 'See every payment and where it is. Use Filters to narrow the list.', 'find-payments'],
            'Account balances' => ['Keep balances up to date', 'Add opening balances, interest and bank charges here. Receipts and advice payments are added for you.', 'account-balances'],
        ],
        Navigation::PETTY_CASHIER => [
            'Receipts' => ['Write receipts', 'Record money SPD receives and print the official receipt. Receipt numbers are given automatically.', 'receipts'],
            'Codes and numbering' => ['Receipt codes', 'Receipt codes, the list of what money can be received for, are kept here. Pick one on every receipt.', 'receipt-setup'],
        ],
        Navigation::ADMIN => [
            'Banks' => ['Set up banks', 'Add banks and branches, then each branch\'s accounts, email contacts, reference formats and PV formats, all on one page per bank.', 'bank-setup'],
            'Accounting' => ['Accounting settings', 'Account types, sub-categories, financial years and which entries count towards bank balances.', 'accounting-setup'],
            'Access' => ['People and signatures', 'Add users and choose their role, upload the signatures used on bank advice, and see the audit trail of every change.', 'users'],
        ],
    ];

    public static function stepsFor(?User $user): array
    {
        $role = optional(optional($user)->role)->name;
        if (!$user || !$role) {
            return [];
        }
        $tourRole = $role === 'Accounts Manager' ? 'Deputy Director Finance' : $role;
        $first = trim(strtok($user->name, ' ')) ?: $user->name;

        $steps = [[
            'title' => 'Welcome to SPD PAY, ' . $first,
            'text' => 'This short tour shows you around as ' . self::article($role) . ' ' . $role . '. It takes about a minute. Use Next to move on, or Skip tour if you\'d rather explore on your own.',
            'target' => null,
        ]];

        $steps[] = [
            'title' => 'Your work at a glance',
            'text' => 'Your dashboard shows what is waiting for you. Click any card to go straight to that work.',
            'target' => '.dash-hero',
            'optional' => true,
        ];

        $links = self::menuLinks($user);
        foreach (self::MENU_STEPS[$tourRole] ?? [] as $label => [$title, $text, $guide]) {
            if (!isset($links[$label])) {
                continue;
            }
            $steps[] = ['title' => $title, 'text' => $text, 'target' => $links[$label], 'guide' => $guide];
        }

        if (isset($links['Reports'])) {
            $steps[] = ['title' => 'Reports', 'text' => 'Run reports on payments' . ($tourRole === Navigation::FRONT_DESK || $tourRole === Navigation::PETTY_CASHIER ? ', receipts' : '') . ' and more, then print them or download them for Excel.', 'target' => $links['Reports'], 'guide' => 'reports'];
        }

        if (in_array($tourRole, [Navigation::CHIEF_CASHIER, 'Deputy Director Finance', Navigation::ADMIN], true)) {
            $steps[] = [
                'title' => 'SPD\'s money at a glance',
                'text' => 'Financial position shows the cash in the banks, payments promised but not yet paid, and money in and out each month, to help with decisions.',
                'target' => '.fin',
                'optional' => true,
                'guide' => 'dashboard',
            ];
        }

        $steps[] = [
            'title' => 'Numbers in gold',
            'text' => 'A number in a gold circle next to a menu item tells you how many items are waiting for you there.',
            'target' => '.sidebar .spd-nav-badge',
            'optional' => true,
        ];

        $signer = \App\Http\Controllers\Admin\SignaturesController::isSigner($user);
        $steps[] = [
            'title' => 'Your account',
            'text' => 'Click your name to ' . ($signer ? 'see the signature used on bank advice, ' : '') . 'open the user guide, take this tour again, or sign out.',
            'target' => '.spd-user',
        ];

        if (isset($links['User guide'])) {
            $steps[] = [
                'title' => 'Help is always here',
                'text' => 'The user guide explains every job step by step in plain English. You\'re all set. Welcome aboard!',
                'target' => $links['User guide'],
            ];
        }

        return $steps;
    }

    /** Menu label => selector for that link in the sidebar (groups target their heading). */
    private static function menuLinks(User $user): array
    {
        $links = [];
        foreach (Navigation::for($user) as $section) {
            foreach ($section['items'] as $item) {
                $links[$item['label']] = !empty($item['children'])
                    ? '.sidebar .nav-dropdown-toggle[data-tour="' . e($item['label']) . '"]'
                    : '.sidebar a.nav-link[href="' . $item['href'] . '"]';
            }
        }

        return $links;
    }

    private static function article(string $word): string
    {
        return in_array(strtolower($word[0] ?? ''), ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a';
    }
}
