<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @stack('meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-stone-50 text-stone-900 antialiased">
    <header class="sticky top-0 z-[1100] border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
            <a href="{{ route('feed') }}" class="flex items-center gap-2 font-semibold tracking-tight">
                <span class="grid size-8 place-items-center rounded-lg bg-teal-700 text-lg font-bold text-white">T</span>
                <span class="text-lg">{{ config('app.name') }}</span>
            </a>
            <nav class="ml-auto flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ route('events.create') }}" class="btn-primary">+ New</a>
                    <a href="{{ route('people.show', auth()->user()) }}" class="avatar" title="Your profile">
                        @include('partials.avatar', ['person' => auth()->user(), 'size' => 'size-9'])
                    </a>
                    <details class="relative">
                        <summary class="btn-ghost cursor-pointer list-none" aria-label="Menu">☰</summary>
                        <div class="absolute right-0 mt-2 w-44 rounded-xl border border-stone-200 bg-white p-1 shadow-lg">
                            <a href="{{ route('feed') }}" class="menu-item">Feed</a>
                            <a href="{{ route('people.show', auth()->user()) }}" class="menu-item">Profile</a>
                            <a href="{{ route('settings.edit') }}" class="menu-item">Settings</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="menu-item w-full text-left">Sign out</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost">Sign in</a>
                    <a href="{{ route('register') }}" class="btn-primary">Join</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 pb-16 pt-4">
        @if (session('status'))
            <div class="mb-4 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->has('rsvp'))
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errors->first('rsvp') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
