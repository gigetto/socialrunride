<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const RADII = [10, 25, 50, 100, 250];

    public function edit(Request $request): View
    {
        return view('settings.edit', ['user' => $request->user(), 'radii' => self::RADII]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:500'],
            'home_location' => ['nullable', 'string', 'max:120'],
            'home_lat' => ['nullable', 'required_with:home_lng', 'numeric', 'between:-90,90'],
            'home_lng' => ['nullable', 'required_with:home_lat', 'numeric', 'between:-180,180'],
            'feed_radius_km' => ['required', 'integer', Rule::in(self::RADII)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('feed')->with('status', 'Settings saved.');
    }
}
