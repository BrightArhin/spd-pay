<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Wording printed on bank advice.
 *
 * The finance title is the line(s) under the Deputy Director Finance's signature ("CERTIFIED BY").
 * It is read when an advice is displayed, so a change applies to every advice in the system.
 * Advice already emailed to a bank is unaffected: the bank received a snapshot image.
 */
class AdviceSettings
{
    public const FINANCE_TITLE_KEY = 'advice.finance_title';
    public const DEFAULT_FINANCE_TITLE = 'DEPUTY DIRECTOR FINANCE';
    public const MAX_LINES = 3;
    public const MAX_LENGTH = 120;

    public static function financeTitle(): string
    {
        $title = self::normalise((string) Setting::get(self::FINANCE_TITLE_KEY, ''));

        return $title !== '' ? $title : self::DEFAULT_FINANCE_TITLE;
    }

    /** Escaped, with one line per configured line, in the same <p> wrapper the signing flow uses. */
    public static function financeTitleHtml(?string $title = null): string
    {
        $lines = explode("\n", $title ?? self::financeTitle());

        return '<p>' . implode('<br>', array_map('e', $lines)) . '</p>';
    }

    public static function setFinanceTitle(string $title): void
    {
        Setting::put(self::FINANCE_TITLE_KEY, self::normalise($title));
    }

    public const COPY_TO_KEY = 'advice.copy_to';

    /** Addresses copied on every bank advice email (one per line in Advice settings). */
    public static function copyTo(): array
    {
        return self::emails((string) Setting::get(self::COPY_TO_KEY, ''));
    }

    public static function setCopyTo(array $emails): void
    {
        Setting::put(self::COPY_TO_KEY, implode("\n", $emails));
    }

    /** Valid, de-duplicated email addresses from text separated by lines, commas or semicolons. */
    public static function emails(string $text): array
    {
        $parts = preg_split('/[\s,;]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($parts, function ($e) {
            return filter_var($e, FILTER_VALIDATE_EMAIL) !== false;
        })));
    }

    /** Trims each line, collapses inner spaces and drops blank lines. */
    public static function normalise(string $title): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $title);
        $lines = array_map(function ($line) {
            return trim(preg_replace('/[ \t]+/', ' ', $line));
        }, $lines);

        return implode("\n", array_values(array_filter($lines, 'strlen')));
    }
}
