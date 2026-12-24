@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <div class="card">
        <p>Welcome, {{ auth()->user()->full_name }}.</p>
        <p class="muted">You are logged in as {{ auth()->user()->role->name }}.</p>
    </div>
@endsection
