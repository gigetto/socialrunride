<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\MagicLoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Passwordless sign-in: we email a one-time link that is valid for 20 minutes.
 * If nobody has that email yet, following the link creates the account.
 */
class MagicLinkController extends Controller
{
    public const TTL_MINUTES = 20;

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = strtolower($data['email']);

        $token = Str::random(48);
        DB::table('login_tokens')->insert([
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Notification::route('mail', $email)->notify(new MagicLoginLink(
            route('login.magic', ['token' => $token]),
            self::TTL_MINUTES,
        ));

        return back()->with('status', "Check your inbox: we sent a sign-in link to {$email}.");
    }

    public function show(Request $request, string $token): RedirectResponse
    {
        $row = DB::table('login_tokens')->where('token_hash', hash('sha256', $token))->first();

        if (! $row || $row->used_at || now()->greaterThan($row->expires_at)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'That sign-in link has expired or was already used. Ask for a new one.']);
        }

        DB::table('login_tokens')->where('id', $row->id)->update(['used_at' => now(), 'updated_at' => now()]);

        $user = User::where('email', $row->email)->first();
        $isNew = false;
        if (! $user) {
            $isNew = true;
            $user = User::create([
                'name' => Str::of(Str::before($row->email, '@'))->replace(['.', '_', '-'], ' ')->title()->toString(),
                'email' => $row->email,
            ]);
        }
        // Following an emailed link proves the address.
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return $isNew
            ? redirect()->route('settings.edit')->with('status', 'Welcome! Check your name and set your home area.')
            : redirect()->intended(route('feed'));
    }
}
