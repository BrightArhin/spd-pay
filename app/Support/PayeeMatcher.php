<?php

namespace App\Support;

use App\Models\Admin\Payee;

/**
 * Finds existing payees that may be the same person or company as a new one, so the user
 * is warned before creating a duplicate. A payee is "similar" when it shares a phone number,
 * or when part of its name matches (a whole word, a near-miss spelling, or the same letters
 * once spaces and punctuation are ignored). Common words like "Ltd" or "Enterprise" don't count.
 */
class PayeeMatcher
{
    /** Words that say nothing about who the payee is. */
    private const NOISE = [
        'the', 'and', 'of', 'for', 'mr', 'mrs', 'ms', 'miss', 'dr', 'rev', 'prof', 'hon', 'nana', 'alhaji',
        'ltd', 'limited', 'co', 'company', 'companies', 'enterprise', 'enterprises', 'ent', 'ventures',
        'group', 'inc', 'plc', 'llc', 'gh', 'ghana', 'services', 'service', 'sons', 'son',
    ];

    /**
     * @param string[] $phones as typed
     * @return array[] [id, name, type, phones[], reasons[], score], strongest first
     */
    public static function similar(string $name, array $phones = [], ?int $exceptId = null, int $limit = 5): array
    {
        $words = self::words($name);
        $compact = implode('', $words);
        $phones = array_values(array_unique(array_filter(array_map([self::class, 'normalisePhone'], $phones))));
        if (!$words && !$phones) {
            return [];
        }

        // Narrow the candidates in SQL; the scoring below decides what really matches.
        $candidates = Payee::query()
            ->when($exceptId, function ($q, $id) { $q->where('id', '!=', $id); })
            ->where(function ($q) use ($words, $phones) {
                foreach ($words as $word) {
                    // The first letters catch spelling slips later in the word ("Asanti" for "Asante").
                    $q->orWhere('name', 'like', '%' . self::escapeLike(mb_substr($word, 0, 3)) . '%');
                }
                foreach ($phones as $phone) {
                    foreach (['phone_number', 'phone_number_2', 'phone_number_3'] as $column) {
                        $q->orWhere($column, (int) $phone);
                    }
                }
            })
            ->limit(500)
            ->get(['id', 'name', 'type', 'phone_number', 'phone_number_2', 'phone_number_3']);

        $matches = [];
        foreach ($candidates as $payee) {
            $reasons = [];
            $score = 0;

            $theirPhones = array_filter(array_map([self::class, 'normalisePhone'], [$payee->phone_number, $payee->phone_number_2, $payee->phone_number_3]));
            $samePhones = array_intersect($phones, $theirPhones);
            if ($samePhones) {
                $reasons[] = 'Same phone number ' . self::formatPhone(reset($samePhones));
                $score += 100;
            }

            $theirWords = self::words((string) $payee->getRawOriginal('name'));
            $theirCompact = implode('', $theirWords);
            if ($compact !== '' && $compact === $theirCompact) {
                $reasons[] = 'Same name';
                $score += 90;
            } elseif ($words && $theirWords) {
                $shared = [];
                foreach ($words as $word) {
                    foreach ($theirWords as $theirs) {
                        if (self::wordsMatch($word, $theirs)) {
                            $shared[] = $theirs;
                            break;
                        }
                    }
                }
                $shared = array_values(array_unique($shared));
                if ($shared) {
                    $quoted = array_map(function ($w) { return '"' . ucfirst($w) . '"'; }, $shared);
                    $reasons[] = 'Name shares ' . (count($quoted) > 1 ? implode(', ', array_slice($quoted, 0, -1)) . ' and ' . end($quoted) : $quoted[0]);
                    $score += 60 * count($shared) / max(count($words), count($theirWords));
                } elseif (mb_strlen($compact) >= 6 && self::closeEnough($compact, $theirCompact)) {
                    $reasons[] = 'Name spelt almost the same';
                    $score += 50;
                }
            }

            if ($reasons) {
                $matches[] = [
                    'id' => $payee->id,
                    'name' => $payee->name,
                    'type' => $payee->type,
                    'phones' => array_values(array_map([self::class, 'formatPhone'], $theirPhones)),
                    'reasons' => $reasons,
                    'score' => round($score, 1),
                ];
            }
        }

        usort($matches, function ($a, $b) {
            return [$b['score'], $a['name']] <=> [$a['score'], $b['name']];
        });

        return array_slice($matches, 0, $limit);
    }

    /** Lower-case name words without punctuation or filler words. */
    public static function words(string $name): array
    {
        $name = mb_strtolower(str_replace('&', ' and ', $name));
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_filter($parts, function ($w) {
            return mb_strlen($w) >= 2 && !in_array($w, self::NOISE, true);
        })));
    }

    /** Ghana numbers as 9 digits (0244123456, 244123456 and +233244123456 are the same); null if not a phone. */
    public static function normalisePhone($phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 12 && strpos($digits, '233') === 0) {
            $digits = substr($digits, 3);
        } elseif (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = substr($digits, 1);
        }

        return strlen($digits) === 9 ? $digits : null;
    }

    public static function formatPhone(?string $nine): string
    {
        return $nine ? '0' . substr($nine, 0, 2) . ' ' . substr($nine, 2, 3) . ' ' . substr($nine, 5) : '';
    }

    private static function wordsMatch(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        $short = min(mb_strlen($a), mb_strlen($b));
        if ($short < 4) {
            return false;
        }
        // "Boateng" / "Boatengs": a plural or short suffix, not a different name like "Asante" / "Asantewaa".
        if (abs(mb_strlen($a) - mb_strlen($b)) <= 2 && (mb_strpos($b, $a) === 0 || mb_strpos($a, $b) === 0)) {
            return true;
        }

        return levenshtein($a, $b) <= ($short >= 7 ? 2 : 1);
    }

    private static function closeEnough(string $a, string $b): bool
    {
        if ($b === '' || abs(strlen($a) - strlen($b)) > 2) {
            return false;
        }

        return levenshtein(substr($a, 0, 255), substr($b, 0, 255)) <= 2;
    }

    private static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
