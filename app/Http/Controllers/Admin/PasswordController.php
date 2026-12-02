<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** "Forgot password" for admins: a reset link by email (needs mail set up in .env). */
class PasswordController extends Controller
{
    public function request(): View
    {
        return view('admin.auth.forgot');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], ['email.*' => 'Enter a valid email address.']);

        // Same answer whether or not the email has an account, so nobody can test addresses.
        Password::sendResetLink(['email' => Str::lower($request->input('email'))]);

        return back()->with('status', 'If this email has an admin account, we sent a link to reset the password. Check your inbox.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('admin.auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('status', 'Password changed. Please sign in.')
            : back()->onlyInput('email')->withErrors(['email' => 'This reset link is not valid any more. Ask for a new one.']);
    }
}
