@extends('layouts.app', ['title' => 'Sign in'])

@section('content')
<div class="mx-auto max-w-md">
    <h1 class="page-title">Sign in</h1>
    <div class="card space-y-6">
        @include('auth._alternatives')
        <div class="flex items-center gap-3 text-xs uppercase text-stone-400"><span class="h-px flex-1 bg-stone-200"></span>or use a password<span class="h-px flex-1 bg-stone-200"></span></div>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" required autocomplete="email" class="input" value="{{ old('email') }}">
                @include('partials.field-error', ['name' => 'email'])
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
            </div>
            <button class="btn-primary w-full py-2.5">Sign in</button>
            <div class="flex justify-between text-sm">
                <a href="{{ route('password.request') }}" class="link">Forgot password?</a>
                <a href="{{ route('register') }}" class="link">Create an account</a>
            </div>
        </form>
    </div>
</div>
@endsection
