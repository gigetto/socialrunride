@if ($person->avatar_url)
    <img src="{{ $person->avatar_url }}" alt="" class="{{ $size ?? 'size-10' }} rounded-full object-cover" referrerpolicy="no-referrer">
@else
    <span class="{{ $size ?? 'size-10' }} grid shrink-0 place-items-center rounded-full bg-teal-100 text-xs font-semibold text-teal-800">{{ $person->initials() }}</span>
@endif
