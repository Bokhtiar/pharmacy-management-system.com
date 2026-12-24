@extends('layouts.guest')

@section('title', 'Log in')

@section('content')
    <h1>Log in</h1>
    <p class="muted">{{ config('app.name') }}</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" maxlength="150" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <label class="check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            Remember me
        </label>
        <button type="submit" class="button">Log in</button>
    </form>
@endsection
