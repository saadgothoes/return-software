<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Forgot password" without email: the login ID plus the recovery code.
 */
class PasswordRecoveryController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'recovery_code' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $user = User::query()->firstWhere('email', $validated['email']);
        $code = mb_strtoupper(trim($validated['recovery_code']));

        if ($user?->recovery_code === null || ! Hash::check($code, $user->recovery_code)) {
            throw ValidationException::withMessages([
                'recovery_code' => 'The login ID or recovery code is wrong. Ask your admin to reset the password.',
            ]);
        }

        $user->changePassword($validated['password']);

        return redirect()
            ->route('login')
            ->with('recovery', ['login' => $user->email, 'code' => $user->issueRecoveryCode()]);
    }
}
