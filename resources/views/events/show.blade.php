@php($start = $event->localStart())
@php($spots = $event->spotsLeft())
@extends('layouts.app', ['title' => $event->title])

@push('meta')
    <meta property="og:title" content="{{ $event->typeEmoji() }} {{ $event->title }}">
    <meta property="og:description" content="{{ $start->format('D j M, H:i') }} · {{ $event->meeting_point }}{{ $event->distance_km ? ' · '.round($event->distance_km, 1).' km' : '' }}">
    <meta property="og:url" content="{{ route('events.show', $event) }}">
    <meta property="og:type" content="website">
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($event->description ?: $event->typeLabel().' from '.$event->meeting_point, 155) }}">
    @unless ($event->isPublic())<meta name="robots" content="noindex">@endunless
@endpush

@section('content')
<article class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <div class="min-w-0 space-y-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="badge {{ $event->type === 'ride' ? 'badge-ride' : 'badge-run' }}">{{ $event->typeEmoji() }} {{ $event->typeLabel() }}</span>
                <span class="badge">{{ $event->isPublic() ? '🌍 Public' : '🔒 Private' }}</span>
                @if ($event->isPast())<span class="badge">Finished</span>@endif
            </div>
            <h1 class="mt-2 text-2xl font-bold sm:text-3xl">{{ $event->title }}</h1>
            <p class="mt-1 text-stone-600">
                {{ $start->format('l j F Y') }} · <strong>{{ $start->format('H:i') }}</strong>
                <span class="text-xs text-stone-500">({{ $event->timezone }})</span>
            </p>
        </div>

        <div class="map h-72 sm:h-96" data-map-view
             data-lat="{{ $event->meeting_lat }}" data-lng="{{ $event->meeting_lng }}"
             data-label="{{ $event->meeting_point }}"
             data-route='@json($event->route ?? [])'></div>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="stat"><dt>Meeting point</dt><dd>{{ $event->meeting_point }}</dd></div>
            <div class="stat"><dt>Distance</dt><dd>{{ $event->distance_km ? rtrim(rtrim(number_format($event->distance_km, 1), '0'), '.').' km' : '—' }}</dd></div>
            <div class="stat"><dt>Pace</dt><dd>{{ $event->pace ?: '—' }}</dd></div>
            <div class="stat"><dt>Spots</dt><dd>{{ $spots === null ? 'Open' : $spots.' left' }}</dd></div>
        </dl>

        <div class="flex flex-wrap gap-2 text-sm">
            <a class="btn-ghost border border-stone-300" target="_blank" rel="noopener"
               href="https://www.google.com/maps/dir/?api=1&destination={{ $event->meeting_lat }},{{ $event->meeting_lng }}">🧭 Directions</a>
            <a class="btn-ghost border border-stone-300" href="{{ route('events.ics', $event) }}">📅 Add to calendar</a>
            @if ($event->gpx_path)
                <a class="btn-ghost border border-stone-300" href="{{ route('events.gpx', $event) }}">⬇️ Download GPX</a>
            @endif
        </div>

        @if ($event->description)
            <div class="card whitespace-pre-line text-stone-800">{{ $event->description }}</div>
        @endif
    </div>

    <aside class="space-y-4">
        <div class="card space-y-3">
            @guest
                <a href="{{ route('login') }}" class="btn-primary block w-full py-3 text-center">Sign in to join</a>
            @else
                @if ($isGoing)
                    <p class="rounded-xl bg-teal-50 px-3 py-2 text-center font-medium text-teal-900">✅ You’re going</p>
                    @unless ($isOrganiser)
                        <form method="POST" action="{{ route('events.unrsvp', $event) }}">@csrf @method('DELETE')
                            <button class="btn-ghost w-full border border-stone-300">Can’t make it</button>
                        </form>
                    @endunless
                @elseif ($event->isPast())
                    <p class="text-center text-stone-500">This event has finished.</p>
                @elseif ($event->isFull())
                    <p class="rounded-xl bg-stone-100 px-3 py-2 text-center">This event is full.</p>
                @else
                    <form method="POST" action="{{ route('events.rsvp', $event) }}">@csrf
                        <button class="btn-primary w-full py-3 text-base">I’m in!</button>
                    </form>
                @endif
            @endguest

            <button type="button" class="btn-secondary w-full" data-share data-url="{{ route('events.show', $event) }}" data-title="{{ $event->title }}">🔗 Share link</button>

            @if ($isOrganiser)
                <a href="{{ route('events.edit', $event) }}" class="btn-ghost block w-full border border-stone-300 text-center">✏️ Edit</a>
            @endif
        </div>

        <div class="card">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-stone-500">Organiser</h2>
            <a href="{{ route('people.show', $event->organiser) }}" class="flex items-center gap-3">
                @include('partials.avatar', ['person' => $event->organiser])
                <span class="font-medium">{{ $event->organiser->name }}</span>
            </a>
        </div>

        <div class="card">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-stone-500">
                Going ({{ $event->attendees_count }}{{ $event->max_attendees ? ' / '.$event->max_attendees : '' }})
            </h2>
            <ul class="space-y-2">
                @foreach ($event->attendees as $person)
                    <li><a href="{{ route('people.show', $person) }}" class="flex items-center gap-2 text-sm">
                        @include('partials.avatar', ['person' => $person, 'size' => 'size-8'])
                        {{ $person->name }}
                    </a></li>
                @endforeach
            </ul>
        </div>
    </aside>
</article>
@endsection
