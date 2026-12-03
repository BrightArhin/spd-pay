<?php

namespace App\Services;

use App\Models\Admin\Advice;
use App\Models\User;
use App\Support\AdviceSettings;
use Illuminate\Support\Carbon;

/**
 * Signs bank advice with the signed-in user's own signature.
 *
 * Everything shown on the letter (image, name, role) is built here from the user's
 * record, never taken from the browser. Name and the Chief Cashier's role are captured at
 * signing time, so later role changes don't alter advice that was already signed. The
 * finance title is configured in Advice settings (AdviceSettings) and applies to all advice.
 */
class AdviceSigner
{
    public const CHIEF_CASHIER = 'cc';
    public const FINANCE = 'dd';

    /**
     * @return array ['signature' => html, 'name' => html, 'role' => html]
     * @throws \RuntimeException when the user has no signature on file
     */
    public static function sign(Advice $advice, User $user, string $slot): array
    {
        if (self::isSigned($advice, $slot)) {
            return self::rendered($advice, $slot);
        }

        $signature = $user->activeSignature;
        if (!$signature) {
            throw new \RuntimeException('You have no signature on file. Ask the administrator to upload your signature before signing.');
        }

        $name = $user->name;
        $roleHtml = $slot === self::FINANCE
            ? AdviceSettings::financeTitleHtml()
            : '<p>' . e(strtoupper(optional($user->role)->name ?? '')) . '</p>';

        $advice->{$slot . '_user_id'} = $user->id;
        $advice->{$slot . '_signature_id'} = $signature->id;
        $advice->{$slot . '_signed_at'} = Carbon::now();
        $advice->{$slot . '_signature'} = '<img class="spd-sign-img" width="200" height="100" src="' . e($signature->imageUrl()) . '" alt="Signature of ' . e($name) . '">';
        $advice->{$slot . '_name'} = '<p>' . e($name) . '</p>';
        $advice->{$slot . '_role'} = $roleHtml;
        $advice->status = $slot === self::CHIEF_CASHIER ? 'CASHIER_SIGNED' : 'FINANCE_SIGNED';
        $advice->save();

        return self::rendered($advice, $slot);
    }

    /** Signed by the new flow, or by the legacy role slots (cashier_sign_id 2 / director_sign_id 1). */
    public static function isSigned(Advice $advice, string $slot): bool
    {
        if ($advice->{$slot . '_user_id'}) {
            return true;
        }

        return $slot === self::CHIEF_CASHIER ? (int) $advice->cashier_sign_id === 2 : (int) $advice->director_sign_id === 1;
    }

    /** The finance title always comes from Advice settings, so changing it updates every advice. */
    public static function rendered(Advice $advice, string $slot): array
    {
        return [
            'signature' => $advice->{$slot . '_signature'},
            'name' => $advice->{$slot . '_name'},
            'role' => $slot === self::FINANCE ? AdviceSettings::financeTitleHtml() : $advice->{$slot . '_role'},
        ];
    }
}
