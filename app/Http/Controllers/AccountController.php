<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * What a logged-in user can change about their own login.
 */
class AccountController extends Controller
{
    public function edit(): View
    {
        return view('account.edit');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $request->user()->changePassword($validated['password'], $request->session()->getId());

        return redirect()->route('account.edit')->with('success', 'Your password was changed.');
    }

    public function recoveryCode(Request $request): RedirectResponse
    {
        $request->validate(['code_password' => ['required', 'current_password']]);

        return redirect()
            ->route('account.edit')
            ->with('recovery', ['login' => $request->user()->email, 'code' => $request->user()->issueRecoveryCode()]);
    }
}
