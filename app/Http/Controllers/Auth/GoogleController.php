<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OrderLookup;
use App\Support\RecentOrders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Customers sign in only with Google. The first time also creates the account
 * (like the old app). Orders placed in this browser before signing in are
 * added to the account when their phone number matches.
 */
class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirect|RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->withErrors(['google' => 'Google sign-in is not set up yet. Please try again later.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, OrderLookup $lookup): RedirectResponse
    {
        if (! $this->configured()) {
            return redirect()->route('login')->withErrors(['google' => 'Google sign-in is not set up yet. Please try again later.']);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::info('Google sign-in failed: '.$e->getMessage());

            return redirect()->route('login')->withErrors(['google' => 'Google sign-in failed. Please try again.']);
        }

        $email = strtolower((string) $google->getEmail());
        if ($email === '') {
            return redirect()->route('login')->withErrors(['google' => 'Your Google account did not share an email address.']);
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first()
            ?? new User(['email' => $email]);

        $user->google_id = $google->getId();
        $user->name = $user->name ?: ($google->getName() ?: strstr($email, '@', true));
        $user->email_verified_at ??= now();
        $user->save();

        if (! $user->profile) {
            $user->profile()->create(['full_name' => $google->getName() ?: null]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // Add this browser's guest orders to the account.
        $recent = RecentOrders::get($request);
        $lookup->claim($user, $recent['refs'], $user->profile()->value('phone') ?? $recent['phone']);

        return redirect()->intended(route('account'));
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }
}
