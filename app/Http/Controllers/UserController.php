<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The admin panel: who can log in.
 */
class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::query()->orderBy('name')->get()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());
        $code = $user->issueRecoveryCode();

        return redirect()
            ->route('users.index')
            ->with('success', "{$user->name} can now log in.")
            ->with('recovery', ['login' => $user->email, 'code' => $code]);
    }

    /**
     * Set a new password for someone who cannot get in.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $password = $request->validateWithBag("user{$user->id}", [
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ])['password'];

        $user->changePassword($password, $request->session()->getId());

        /* Otherwise the old recovery code would let a locked-out person back in. */
        if (! $user->is($request->user())) {
            $user->forceFill(['recovery_code' => null])->save();
        }

        return redirect()->route('users.index')->with('success', "Password of {$user->name} was changed.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('users.index')->with('error', 'You cannot remove your own login.');
        }

        if ($user->hasData()) {
            return redirect()->route('users.index')->with('error', "{$user->name} has saved data, so the login was not removed. Set a new password to block access.");
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', "{$user->name} was removed.");
    }
}
