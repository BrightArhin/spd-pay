<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Models\User;
use App\Support\AdviceSettings;
use App\Support\SendingPin;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AdviceSettingsController extends AppBaseController
{
    public function edit()
    {
        $senders = SendingPin::senders();
        $setBy = User::whereIn('id', $senders->pluck('sending_pin_set_by')->filter()->unique())->pluck('name', 'id');

        return view('admin.advice_settings.edit', [
            'financeTitle' => AdviceSettings::financeTitle(),
            'defaultTitle' => AdviceSettings::DEFAULT_FINANCE_TITLE,
            'copyTo' => AdviceSettings::copyTo(),
            'senders' => $senders,
            'pinSetBy' => $setBy,
        ]);
    }

    public function setPin(Request $request, User $user)
    {
        abort_unless(SendingPin::canSend($user), 404);

        Validator::make($request->all(), [
            'pin' => [
                'required',
                'confirmed',
                function ($attribute, $value, $fail) {
                    if ($problem = SendingPin::weakness((string) $value)) {
                        $fail($problem);
                    }
                },
            ],
        ], [
            'pin.required' => 'Enter a 4-digit PIN.',
            'pin.confirmed' => 'The two PINs are not the same. Type the same PIN in both boxes.',
        ])->validateWithBag('pin');

        $hadPin = (bool) $user->sending_pin;
        SendingPin::set($user, (string) $request->input('pin'), Auth::user());
        Flash::success(($hadPin ? 'New sending PIN saved for ' : 'Sending PIN saved for ') . $user->name . '. Tell them the PIN in person; SPD PAY never shows it again.');

        return redirect()->to(route('admin.adviceSettings.edit') . '#sending-pins');
    }

    public function removePin(User $user)
    {
        abort_unless(SendingPin::canSend($user) || $user->sending_pin, 404);
        SendingPin::remove($user);
        Flash::success('Sending PIN removed for ' . $user->name . '. They can no longer send advice to banks until you set a new one.');

        return redirect()->to(route('admin.adviceSettings.edit') . '#sending-pins');
    }

    public function update(Request $request)
    {
        $request->merge(['finance_title' => AdviceSettings::normalise((string) $request->input('finance_title'))]);
        $request->validate([
            'finance_title' => [
                'required',
                'string',
                'max:' . AdviceSettings::MAX_LENGTH,
                function ($attribute, $value, $fail) {
                    if (count(explode("\n", $value)) > AdviceSettings::MAX_LINES) {
                        $fail('Use at most ' . AdviceSettings::MAX_LINES . ' lines.');
                    }
                },
            ],
            'copy_to' => [
                'nullable',
                'string',
                'max:2000',
                function ($attribute, $value, $fail) {
                    foreach (preg_split('/[\s,;]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) as $email) {
                        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                            $fail('"' . $email . '" is not a valid email address.');
                            return;
                        }
                    }
                },
            ],
        ], [
            'finance_title.required' => 'Enter the title to print under the signature.',
        ], ['finance_title' => 'title']);

        $changed = false;
        if ($request->input('finance_title') !== AdviceSettings::financeTitle()) {
            AdviceSettings::setFinanceTitle($request->input('finance_title'));
            $changed = true;
        }
        if ($request->has('copy_to')) {
            $copyTo = AdviceSettings::emails((string) $request->input('copy_to'));
            if ($copyTo !== AdviceSettings::copyTo()) {
                AdviceSettings::setCopyTo($copyTo);
                $changed = true;
            }
        }

        if ($changed) {
            Flash::success('Advice settings saved.');
        } else {
            Flash::info('No changes to save.');
        }

        return redirect()->route('admin.adviceSettings.edit');
    }
}
