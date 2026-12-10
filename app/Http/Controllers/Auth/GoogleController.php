<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in didn’t complete. Please try again.']);
        }

        $email = strtolower((string) $google->getEmail());
        if ($email === '') {
            return redirect()->route('login')->withErrors(['email' => 'Your Google account didn’t share an email address.']);
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        $isNew = false;
        if (! $user) {
            $isNew = true;
            $user = User::create([
                'name' => $google->getName() ?: $email,
                'email' => $email,
            ]);
        }

        $user->forceFill([
            'google_id' => $google->getId(),
            'avatar_url' => $user->avatar_url ?: $google->getAvatar(),
            'email_verified_at' => $user->email_verified_at ?: now(),
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $isNew
            ? redirect()->route('settings.edit')->with('status', 'Welcome! Set your home area so we can show runs and rides near you.')
            : redirect()->intended(route('feed'));
    }
}
