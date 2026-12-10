@extends('layouts.app', ['title' => 'Settings'])

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="page-title">Settings</h1>
    <form method="POST" action="{{ route('settings.update') }}" class="card space-y-5">
        @csrf @method('PUT')
        <div>
            <label class="label" for="name">Name</label>
            <input id="name" name="name" required maxlength="80" class="input" value="{{ old('name', $user->name) }}">
            @include('partials.field-error', ['name' => 'name'])
        </div>
        <div>
            <label class="label" for="bio">About you</label>
            <textarea id="bio" name="bio" rows="2" maxlength="500" class="input" placeholder="Easy-paced runner, loves a coffee stop">{{ old('bio', $user->bio) }}</textarea>
        </div>

        <div>
            <label class="label" for="home_location">Home area</label>
            <input id="home_location" name="home_location" maxlength="120" class="input" placeholder="e.g. Hackney, London" value="{{ old('home_location', $user->home_location) }}">
            <p class="mb-2 mt-1 text-xs text-stone-500">Tap the map to set roughly where you are. Only used to pick nearby events; it isn’t shown to anyone.</p>
            <div class="map h-64" data-map-picker data-lat="{{ old('home_lat', $user->home_lat) }}" data-lng="{{ old('home_lng', $user->home_lng) }}" data-route="[]"></div>
            <div class="mt-2 flex items-center justify-between">
                <button type="button" class="btn-ghost border border-stone-300 text-sm" data-picker-locate>📍 Use my location</button>
                <span class="text-xs text-stone-500" data-picker-coords></span>
            </div>
            <input type="hidden" name="home_lat" value="{{ old('home_lat', $user->home_lat) }}" data-lat-input>
            <input type="hidden" name="home_lng" value="{{ old('home_lng', $user->home_lng) }}" data-lng-input>
            @include('partials.field-error', ['name' => 'home_lat'])
        </div>

        <div>
            <label class="label" for="feed_radius_km">Show events within</label>
            <select id="feed_radius_km" name="feed_radius_km" class="input">
                @foreach ($radii as $r)<option value="{{ $r }}" @selected(old('feed_radius_km', $user->feed_radius_km) == $r)>{{ $r }} km</option>@endforeach
            </select>
        </div>

        <details class="rounded-xl border border-stone-200 p-3" @if($errors->has('password')) open @endif>
            <summary class="cursor-pointer text-sm font-medium">{{ $user->password ? 'Change password' : 'Add a password (optional)' }}</summary>
            <div class="mt-3 space-y-3">
                <input name="password" type="password" minlength="8" autocomplete="new-password" class="input" placeholder="New password">
                <input name="password_confirmation" type="password" autocomplete="new-password" class="input" placeholder="Confirm new password">
                @include('partials.field-error', ['name' => 'password'])
            </div>
        </details>

        <div class="flex justify-end"><button class="btn-primary px-6 py-2.5">Save</button></div>
    </form>
</div>
@endsection
