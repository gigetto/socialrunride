@extends('layouts.app')

@section('content')
    @guest
        <section class="mb-6 rounded-3xl bg-gradient-to-br from-teal-700 to-emerald-600 p-6 text-white sm:p-10">
            <h1 class="text-2xl font-bold sm:text-4xl">Run and ride together.</h1>
            <p class="mt-2 max-w-xl text-teal-50">Organise social runs and rides with your tribe, share the route, and see who’s coming. Find public meet-ups near you.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="rounded-xl bg-white px-4 py-2.5 font-semibold text-teal-800">Create an account</a>
                <a href="{{ route('login') }}" class="rounded-xl border border-white/40 px-4 py-2.5 font-semibold">Sign in</a>
            </div>
        </section>
    @endguest

    @if ($mine->isNotEmpty())
        <section class="mb-8">
            <h2 class="section-title">Your upcoming</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($mine as $event) @include('partials.event-card') @endforeach
            </div>
        </section>
    @endif

    @if ($fromFollowing->isNotEmpty())
        <section class="mb-8">
            <h2 class="section-title">From people you follow</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($fromFollowing as $event) @include('partials.event-card') @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="section-title mb-0">{{ $origin ? 'Near '.$origin['label'] : 'Upcoming public runs & rides' }}</h2>
                @if ($origin)<p class="text-sm text-stone-500">Within {{ $radius }} km</p>@endif
            </div>
            <form method="GET" action="{{ route('feed') }}" class="flex flex-wrap items-center gap-2 text-sm" data-feed-filter>
                @if (request('lat'))<input type="hidden" name="lat" value="{{ request('lat') }}"><input type="hidden" name="lng" value="{{ request('lng') }}">@endif
                <select name="type" class="input w-auto! py-1.5" onchange="this.form.submit()">
                    <option value="">Runs & rides</option>
                    <option value="run" @selected($type === 'run')>Runs</option>
                    <option value="ride" @selected($type === 'ride')>Rides</option>
                </select>
                @if ($origin)
                    <select name="radius" class="input w-auto! py-1.5" onchange="this.form.submit()">
                        @foreach ([10, 25, 50, 100, 250] as $r)<option value="{{ $r }}" @selected($radius === $r)>{{ $r }} km</option>@endforeach
                    </select>
                @endif
                <button type="button" class="btn-ghost border border-stone-300" data-use-location>📍 Near me</button>
            </form>
        </div>

        @if (! $origin)
            <p class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Showing everything. Tap <strong>Near me</strong>@auth or <a class="underline" href="{{ route('settings.edit') }}">set your home area</a>@endauth to see what’s local.
            </p>
        @endif

        @if ($events->isEmpty())
            <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center text-stone-600">
                <p>No public runs or rides here yet.</p>
                <a href="{{ route('events.create') }}" class="btn-primary mt-4 inline-block">Organise the first one</a>
            </div>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($events as $event) @include('partials.event-card') @endforeach
            </div>
        @endif
    </section>
@endsection
