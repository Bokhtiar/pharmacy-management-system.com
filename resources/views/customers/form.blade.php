@extends('layouts.app')

@section('title', $customer->exists ? 'Edit customer' : 'Add customer')

@section('content')
    <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="card form">
        @csrf
        @if ($customer->exists)
            @method('PUT')
        @endif
        <x-field name="full_name" label="Full name" :value="$customer->full_name" required maxlength="120" />
        <x-field name="phone" label="Phone" type="tel" :value="$customer->phone" required maxlength="30" />
        <x-field name="address" label="Address" type="textarea" :value="$customer->address" maxlength="1000" />
        <x-field name="notes" label="Notes" type="textarea" :value="$customer->notes" maxlength="2000" hint="Chronic illness, allergies" />
        <button type="submit" class="button">Save</button>
        <a class="button button-secondary" href="{{ $customer->exists ? route('customers.show', $customer) : route('customers.index') }}">Cancel</a>
    </form>
@endsection
