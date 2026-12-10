@extends('layouts.app', ['title' => 'Join'])

@section('content')
<div class="mx-auto max-w-md">
    <h1 class="page-title">Create your account</h1>
    <div class="card space-y-6">
        @include('auth._alternatives')
        <div class="flex items-center gap-3 text-xs uppercase text-stone-400"><span class="h-px flex-1 bg-stone-200"></span>or with a password<span class="h-px flex-1 bg-stone-200"></span></div>
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="name">Your name</label>
                <input id="name" name="name" required autocomplete="name" class="input" value="{{ old('name') }}">
                @include('partials.field-error', ['name' => 'name'])
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" required autocomplete="email" class="input" value="{{ old('email') }}">
                @include('partials.field-error', ['name' => 'email'])
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" minlength="8" class="input">
                @include('partials.field-error', ['name' => 'password'])
            </div>
            <div>
                <label class="label" for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button class="btn-primary w-full py-2.5">Create account</button>
            <p class="text-center text-sm">Already have one? <a href="{{ route('login') }}" class="link">Sign in</a></p>
        </form>
    </div>
</div>
@endsection
