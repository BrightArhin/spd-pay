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
            'signature' => self::safeSignature($advice->{$slot . '_signature'}),
            'name' => self::safeText($advice->{$slot . '_name'}),
            'role' => $slot === self::FINANCE ? AdviceSettings::financeTitleHtml() : self::safeText($advice->{$slot . '_role'}),
        ];
    }

    /**
     * The pages put these values straight into the letter as HTML, so what is stored is never
     * trusted: a name or role is reduced to its plain words. (On 28 November 2026 an intruder
     * stored script code in these fields; it ran for whoever opened the advice.)
     */
    public static function safeText($stored): string
    {
        $text = strip_tags(html_entity_decode((string) $stored, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? '' : '<p>' . e($text) . '</p>';
    }

    /**
     * Only a signature picture kept by this application is shown: an uploaded file under
     * /storage/uploads, or a signer's own signature image. The tag is rebuilt from the address
     * alone, so nothing else that was stored with it reaches the browser.
     */
    public static function safeSignature($stored): string
    {
        $src = self::ownPicture($stored);

        return $src === null ? '' : '<img class="spd-sign-img" width="200" height="100" src="' . e($src) . '" alt="Signature">';
    }

    /**
     * Advice signed before signatures were kept per user names an uploaded picture
     * (/storage/uploads/<file>). Returns that file's name, or null for anything else.
     */
    public static function uploadedFile($stored): ?string
    {
        $src = self::ownPicture($stored);
        if ($src === null || !preg_match('#^/storage/uploads/([A-Za-z0-9_-]+\.(?:png|jpe?g|gif))$#i', (string) parse_url($src, PHP_URL_PATH), $m)) {
            return null;
        }

        return $m[1];
    }

    /** The address of the stored signature picture when it is one of this application's own, else null. */
    private static function ownPicture($stored): ?string
    {
        if (!preg_match('/<img\b[^>]*?\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', (string) $stored, $m)) {
            return null;
        }
        $src = html_entity_decode(trim($m[1] ?? '') ?: (trim($m[2] ?? '') ?: trim($m[3] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = parse_url($src);
        if ($parts === false || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])) {
            return null;
        }
        if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }
        if (isset($parts['host']) && !in_array(strtolower($parts['host']), self::ownHosts(), true)) {
            return null;
        }
        if (!preg_match('#^/(storage/uploads/[A-Za-z0-9_-]+\.(png|jpe?g|gif)|admin/user-signatures/\d+/image)$#i', $parts['path'] ?? '')) {
            return null;
        }

        return $src;
    }

    /** Host names this application is served from. */
    private static function ownHosts(): array
    {
        $hosts = array_merge(
            [parse_url((string) config('app.url'), PHP_URL_HOST), app()->bound('request') ? request()->getHost() : null],
            (array) config('app.trusted_hosts', [])
        );

        return array_values(array_unique(array_map('strtolower', array_filter($hosts))));
    }
}
