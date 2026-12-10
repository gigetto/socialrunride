@php($editing = $event->exists)
@extends('layouts.app', ['title' => $editing ? 'Edit event' : 'New run or ride'])

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="page-title">{{ $editing ? 'Edit '.$event->title : 'Organise a run or ride' }}</h1>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('events.update', $event) : route('events.store') }}"
          class="card space-y-5" data-event-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <fieldset>
            <legend class="label">What is it?</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (['run' => '🏃 Run', 'ride' => '🚴 Ride'] as $value => $label)
                    <label class="choice">
                        <input type="radio" name="type" value="{{ $value }}" class="peer sr-only" @checked(old('type', $event->type) === $value)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <label class="label" for="title">Title</label>
            <input id="title" name="title" required maxlength="120" class="input" placeholder="Saturday social 10k" value="{{ old('title', $event->title) }}">
            @include('partials.field-error', ['name' => 'title'])
        </div>

        <div>
            <label class="label" for="starts_at">Date and start time</label>
            <input id="starts_at" name="starts_at" type="datetime-local" required class="input"
                   value="{{ old('starts_at', $editing ? $event->localStart()->format('Y-m-d\TH:i') : '') }}">
            <input type="hidden" name="timezone" value="{{ old('timezone', $editing ? $event->timezone : config('app.timezone')) }}" @unless($editing) data-browser-timezone @endunless>
            <p class="mt-1 text-xs text-stone-500" data-timezone-label></p>
            @include('partials.field-error', ['name' => 'starts_at'])
            @include('partials.field-error', ['name' => 'timezone'])
        </div>

        <div>
            <label class="label" for="gpx">Route (GPX file, optional)</label>
            <input id="gpx" name="gpx" type="file" accept=".gpx,application/gpx+xml" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-teal-800" data-gpx-input>
            <p class="mt-1 text-xs text-stone-500">Export a GPX from Strava, Komoot, Garmin or RideWithGPS. Max 5 MB.</p>
            @if ($editing && $event->gpx_path)
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_gpx" value="1" data-remove-gpx> Remove current route ({{ $event->gpx_original_name }})</label>
            @endif
            @include('partials.field-error', ['name' => 'gpx'])
        </div>

        <div>
            <label class="label" for="meeting_point">Meeting point</label>
            <input id="meeting_point" name="meeting_point" required maxlength="200" class="input" placeholder="Café at the park gates" value="{{ old('meeting_point', $event->meeting_point) }}">
            @include('partials.field-error', ['name' => 'meeting_point'])
            <p class="mb-2 mt-2 text-xs text-stone-500">Tap the map to drop the meeting pin. With a GPX file it starts at the route start.</p>
            <div class="map h-72" data-map-picker
                 data-lat="{{ old('meeting_lat', $event->meeting_lat) }}"
                 data-lng="{{ old('meeting_lng', $event->meeting_lng) }}"
                 data-route='@json($event->route ?? [])'></div>
            <div class="mt-2 flex items-center justify-between">
                <button type="button" class="btn-ghost border border-stone-300 text-sm" data-picker-locate>📍 Use my location</button>
                <span class="text-xs text-stone-500" data-picker-coords></span>
            </div>
            <input type="hidden" name="meeting_lat" value="{{ old('meeting_lat', $event->meeting_lat) }}" data-lat-input>
            <input type="hidden" name="meeting_lng" value="{{ old('meeting_lng', $event->meeting_lng) }}" data-lng-input>
            @include('partials.field-error', ['name' => 'meeting_lat'])
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label" for="distance_km">Distance (km)</label>
                <input id="distance_km" name="distance_km" type="number" step="0.1" min="0" inputmode="decimal" class="input" value="{{ old('distance_km', $event->distance_km) }}" data-distance-input>
                @include('partials.field-error', ['name' => 'distance_km'])
            </div>
            <div>
                <label class="label" for="pace">Pace</label>
                <input id="pace" name="pace" maxlength="60" class="input" placeholder="{{ $event->type === 'ride' ? '25 km/h, no drop' : '6:00/km, chatty' }}" value="{{ old('pace', $event->pace) }}">
                @include('partials.field-error', ['name' => 'pace'])
            </div>
        </div>

        <fieldset>
            <legend class="label">Who can see it?</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                <label class="choice">
                    <input type="radio" name="visibility" value="public" class="peer sr-only" @checked(old('visibility', $event->visibility) === 'public')>
                    <span><strong>🌍 Public</strong><br><span class="text-xs font-normal text-stone-500">Shown in the local feed</span></span>
                </label>
                <label class="choice">
                    <input type="radio" name="visibility" value="private" class="peer sr-only" @checked(old('visibility', $event->visibility) === 'private')>
                    <span><strong>🔒 Private</strong><br><span class="text-xs font-normal text-stone-500">Only people with the link</span></span>
                </label>
            </div>
        </fieldset>

        <div>
            <label class="label" for="max_attendees">Max people (optional)</label>
            <input id="max_attendees" name="max_attendees" type="number" min="1" inputmode="numeric" class="input" placeholder="No limit" value="{{ old('max_attendees', $event->max_attendees) }}">
            @include('partials.field-error', ['name' => 'max_attendees'])
        </div>

        <div>
            <label class="label" for="description">Details</label>
            <textarea id="description" name="description" rows="5" maxlength="5000" class="input" placeholder="Route notes, coffee stop, what to bring…">{{ old('description', $event->description) }}</textarea>
            @include('partials.field-error', ['name' => 'description'])
        </div>

        <div class="flex items-center justify-between gap-3">
            <a href="{{ $editing ? route('events.show', $event) : route('feed') }}" class="btn-ghost">Cancel</a>
            <button class="btn-primary px-6 py-2.5">{{ $editing ? 'Save changes' : 'Publish' }}</button>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('events.destroy', $event) }}" class="mt-6 text-center" onsubmit="return confirm('Delete this event? Everyone’s RSVP goes with it.')">
            @csrf @method('DELETE')
            <button class="text-sm text-red-700 underline">Delete event</button>
        </form>
    @endif
</div>
@endsection
