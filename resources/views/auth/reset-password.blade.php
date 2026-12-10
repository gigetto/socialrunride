@extends('layouts.app', ['title' => 'Choose a new password'])

@section('content')
<div class="mx-auto max-w-md">
    <h1 class="page-title">Choose a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="card space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" name="email" type="email" required class="input" value="{{ old('email', $email) }}">
            @include('partials.field-error', ['name' => 'email'])
        </div>
        <div>
            <label class="label" for="password">New password</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
            @include('partials.field-error', ['name' => 'password'])
        </div>
        <div>
            <label class="label" for="password_confirmation">Confirm</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </div>
        <button class="btn-primary w-full py-2.5">Save password</button>
    </form>
</div>
@endsection
