@extends('layouts.app', ['title' => 'Reset password'])

@section('content')
<div class="mx-auto max-w-md">
    <h1 class="page-title">Reset your password</h1>
    <form method="POST" action="{{ route('password.email') }}" class="card space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" name="email" type="email" required class="input" value="{{ old('email') }}">
            @include('partials.field-error', ['name' => 'email'])
        </div>
        <button class="btn-primary w-full py-2.5">Email me a reset link</button>
    </form>
</div>
@endsection
