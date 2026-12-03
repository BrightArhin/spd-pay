<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The 4-digit PIN a user enters to email a bank advice to the bank. Only the administrator sets it.
 * It is stored hashed, and locks after MAX_FAILURES wrong tries in a row until the administrator sets a new one.
 */
class SendingPin
{
    public const MAX_FAILURES = 5;
    public const SENDER_ROLES = [Navigation::CHIEF_CASHIER, Navigation::ADMIN];

    public const NONE = 'none';
    public const ACTIVE = 'active';
    public const LOCKED = 'locked';

    /** Users whose role is allowed to send advice to banks (they are the ones who need a PIN). */
    public static function senders(): Collection
    {
        return User::with('role')
            ->whereHas('role', function ($q) { $q->whereIn('name', self::SENDER_ROLES); })
            ->orderBy('name')
            ->get();
    }

    public static function canSend(User $user): bool
    {
        return in_array(optional($user->role)->name, self::SENDER_ROLES, true);
    }

    public static function status(User $user): string
    {
        if (!$user->sending_pin) {
            return self::NONE;
        }

        return $user->sending_pin_locked_at ? self::LOCKED : self::ACTIVE;
    }

    /** Why a PIN can't be used, in plain words, or null when it's fine. */
    public static function weakness(string $pin): ?string
    {
        if (!preg_match('/^\d{4}$/', $pin)) {
            return 'The PIN must be exactly 4 numbers.';
        }
        if (count(array_unique(str_split($pin))) === 1) {
            return 'Don\'t use the same number four times. Choose a PIN that is hard to guess.';
        }
        if (strpos('0123456789', $pin) !== false || strpos('9876543210', $pin) !== false) {
            return 'Don\'t use numbers in order, like 1234. Choose a PIN that is hard to guess.';
        }

        return null;
    }

    public static function set(User $user, string $pin, User $by): void
    {
        DB::table('users')->where('id', $user->id)->update([
            'sending_pin' => Hash::make($pin),
            'sending_pin_set_at' => now(),
            'sending_pin_set_by' => $by->id,
            'sending_pin_failures' => 0,
            'sending_pin_locked_at' => null,
        ]);
    }

    public static function remove(User $user): void
    {
        DB::table('users')->where('id', $user->id)->update([
            'sending_pin' => null,
            'sending_pin_set_at' => null,
            'sending_pin_set_by' => null,
            'sending_pin_failures' => 0,
            'sending_pin_locked_at' => null,
        ]);
    }

    /** Null when the PIN is right; otherwise the message to show. Wrong tries are counted. */
    public static function check(User $user, string $pin): ?string
    {
        $row = DB::table('users')->where('id', $user->id)
            ->first(['sending_pin', 'sending_pin_failures', 'sending_pin_locked_at']);

        if (!$row || !$row->sending_pin) {
            return 'You don\'t have a sending PIN yet. Ask the administrator to set one for you.';
        }
        if ($row->sending_pin_locked_at) {
            return self::lockedMessage();
        }
        if (Hash::check($pin, $row->sending_pin)) {
            if ($row->sending_pin_failures) {
                DB::table('users')->where('id', $user->id)->update(['sending_pin_failures' => 0]);
            }

            return null;
        }

        DB::table('users')->where('id', $user->id)->update(['sending_pin_failures' => DB::raw('sending_pin_failures + 1')]);
        $failures = (int) DB::table('users')->where('id', $user->id)->value('sending_pin_failures');
        if ($failures >= self::MAX_FAILURES) {
            DB::table('users')->where('id', $user->id)->whereNull('sending_pin_locked_at')->update(['sending_pin_locked_at' => now()]);

            return self::lockedMessage();
        }
        $left = self::MAX_FAILURES - $failures;

        return 'That PIN is not correct. ' . $left . ' ' . ($left === 1 ? 'try' : 'tries') . ' left before it locks.';
    }

    public static function lockedMessage(): string
    {
        return 'Your sending PIN is locked after ' . self::MAX_FAILURES . ' wrong tries. Ask the administrator to set a new one.';
    }
}
