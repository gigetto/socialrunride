@php($start = $event->localStart())
<a href="{{ route('events.show', $event) }}" class="block rounded-2xl border border-stone-200 bg-white p-4 shadow-sm transition hover:border-teal-400 hover:shadow">
    <div class="flex items-start gap-3">
        <div class="w-14 shrink-0 rounded-xl bg-stone-100 py-2 text-center">
            <div class="text-[11px] font-semibold uppercase text-teal-700">{{ $start->format('M') }}</div>
            <div class="text-xl font-bold leading-none">{{ $start->format('j') }}</div>
            <div class="text-[11px] text-stone-500">{{ $start->format('D') }}</div>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 text-xs text-stone-500">
                <span class="badge {{ $event->type === 'ride' ? 'badge-ride' : 'badge-run' }}">{{ $event->typeEmoji() }} {{ $event->typeLabel() }}</span>
                <span>{{ $start->format('H:i') }}</span>
                @unless ($event->isPublic())<span class="badge">🔒 Private</span>@endunless
            </div>
            <h3 class="mt-1 truncate font-semibold">{{ $event->title }}</h3>
            <p class="truncate text-sm text-stone-600">📍 {{ $event->meeting_point }}</p>
            <p class="mt-1 text-xs text-stone-500">
                @if ($event->distance_km) {{ rtrim(rtrim(number_format($event->distance_km, 1), '0'), '.') }} km @endif
                @if ($event->pace) · {{ $event->pace }} @endif
                · {{ $event->attendees_count }} going
                @if (isset($event->distance)) · {{ $event->distance < 1 ? '<1' : round($event->distance) }} km away @endif
                @if ($event->relationLoaded('organiser')) · by {{ $event->organiser->name }} @endif
            </p>
        </div>
    </div>
</a>
