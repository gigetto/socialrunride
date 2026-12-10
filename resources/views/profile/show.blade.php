@extends('layouts.app', ['title' => $person->name])

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div class="card flex flex-wrap items-center gap-4">
        @include('partials.avatar', ['person' => $person, 'size' => 'size-16'])
        <div class="min-w-0 flex-1">
            <h1 class="text-xl font-bold">{{ $person->name }}</h1>
            <p class="text-sm text-stone-500">{{ $person->followers_count }} followers · following {{ $person->following_count }}</p>
            @if ($person->bio)<p class="mt-1 text-sm text-stone-700">{{ $person->bio }}</p>@endif
        </div>
        @auth
            @if ($isMe)
                <a href="{{ route('settings.edit') }}" class="btn-ghost border border-stone-300">Edit profile</a>
            @elseif ($isFollowing)
                <form method="POST" action="{{ route('people.unfollow', $person) }}">@csrf @method('DELETE')
                    <button class="btn-ghost border border-stone-300">Following ✓</button>
                </form>
            @else
                <form method="POST" action="{{ route('people.follow', $person) }}">@csrf
                    <button class="btn-primary">Follow</button>
                </form>
            @endif
        @endauth
    </div>

    <section>
        <h2 class="section-title">Upcoming runs & rides</h2>
        @forelse ($events as $event)
            <div class="mb-3">@include('partials.event-card')</div>
        @empty
            <p class="text-stone-500">Nothing planned yet.</p>
        @endforelse
    </section>
</div>
@endsection
