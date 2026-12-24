@extends('layouts.app')

@section('title', 'Change password')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="card form">
        @csrf
        @method('PUT')
        <x-field name="current_password" label="Current password" type="password" required autocomplete="current-password" />
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" hint="At least 8 characters. Other devices will be logged out." />
        <x-field name="password_confirmation" label="Confirm new password" type="password" required autocomplete="new-password" />
        <button type="submit" class="button">Change password</button>
    </form>
@endsection
