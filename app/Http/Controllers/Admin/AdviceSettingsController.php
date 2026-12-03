<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Support\AdviceSettings;
use Flash;
use Illuminate\Http\Request;

class AdviceSettingsController extends AppBaseController
{
    public function edit()
    {
        return view('admin.advice_settings.edit', [
            'financeTitle' => AdviceSettings::financeTitle(),
            'defaultTitle' => AdviceSettings::DEFAULT_FINANCE_TITLE,
        ]);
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
        ], [
            'finance_title.required' => 'Enter the title to print under the signature.',
        ], ['finance_title' => 'title']);

        if ($request->input('finance_title') === AdviceSettings::financeTitle()) {
            Flash::info('No changes to save.');
        } else {
            AdviceSettings::setFinanceTitle($request->input('finance_title'));
            Flash::success('Advice settings saved. Every bank advice now shows the new title.');
        }

        return redirect()->route('admin.adviceSettings.edit');
    }
}
