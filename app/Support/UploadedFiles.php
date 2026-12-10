<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Files staff upload: cheque collection scans, and the signature pictures used before signatures
 * were kept per user. Their address is still /storage/uploads/<name>, but they are no longer in
 * a public folder: the application hands them out, to signed-in staff only (see
 * UploadedFileController). On 28 November 2026 an outsider copied real signatures from the
 * public folder onto a forged advice.
 *
 * New files go to storage/app/uploads. "php artisan uploads:make-private" moves the old ones
 * there; until it has run they are still found in the old place.
 */
class UploadedFiles
{
    public const DIR = 'uploads';

    /** Shown in the browser; anything else is offered as a download. */
    private const INLINE = ['png', 'jpg', 'jpeg', 'gif', 'pdf'];

    /** Full path of an uploaded file, or null when the name is not a plain file name or nothing is there. */
    public static function path(?string $name): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9]{1,5}$/', (string) $name)) {
            return null;
        }
        foreach (array_merge([self::privateDir()], self::publicDirs()) as $dir) {
            if (is_file($dir . DIRECTORY_SEPARATOR . $name)) {
                return $dir . DIRECTORY_SEPARATOR . $name;
            }
        }

        return null;
    }

    public static function opensInBrowser(string $name): bool
    {
        return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::INLINE, true);
    }

    public static function delete(?string $name): void
    {
        while ($path = self::path($name)) {
            if (!@unlink($path)) {
                break;
            }
        }
    }

    /**
     * Moves every file still in the public folder to the private one.
     *
     * @return array ['moved' => int, 'kept' => string[] names that could not be moved]
     */
    public static function makePrivate(): array
    {
        $target = self::privateDir();
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        $moved = 0;
        $kept = [];

        foreach (self::publicDirs() as $dir) {
            foreach (is_dir($dir) ? scandir($dir) : [] as $name) {
                $from = $dir . DIRECTORY_SEPARATOR . $name;
                if ($name[0] === '.' || !is_file($from)) {
                    continue;
                }
                $to = $target . DIRECTORY_SEPARATOR . $name;
                if (is_file($to)) {
                    // Already there: drop the public copy only when it is the same file.
                    if (hash_file('sha256', $from) === hash_file('sha256', $to) && @unlink($from)) {
                        $moved++;
                    } else {
                        $kept[] = $name;
                    }
                    continue;
                }
                if (@rename($from, $to) || (@copy($from, $to) && @unlink($from))) {
                    $moved++;
                } else {
                    $kept[] = $name;
                }
            }
        }

        return ['moved' => $moved, 'kept' => $kept];
    }

    private static function privateDir(): string
    {
        return rtrim(Storage::disk('local')->path(self::DIR), '/\\');
    }

    /** The old public places: the "public" disk, and public/storage when that is a real folder. */
    private static function publicDirs(): array
    {
        $dirs = [rtrim(Storage::disk('public')->path(self::DIR), '/\\')];
        $linked = public_path('storage' . DIRECTORY_SEPARATOR . self::DIR);
        if (is_dir($linked) && realpath($linked) !== realpath($dirs[0]) && realpath($linked) !== realpath(self::privateDir())) {
            $dirs[] = $linked;
        }

        return $dirs;
    }
}
