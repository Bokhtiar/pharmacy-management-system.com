@extends('layouts.app')

@section('title', $supplier->exists ? 'Edit supplier' : 'Add supplier')

@section('content')
    <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card form">
        @csrf
        @if ($supplier->exists)
            @method('PUT')
        @endif
        <x-field name="name" label="Name" :value="$supplier->name" required maxlength="150" />
        <x-field name="contact_person" label="Contact person" :value="$supplier->contact_person" maxlength="120" />
        <x-field name="phone" label="Phone" type="tel" :value="$supplier->phone" required maxlength="30" />
        <x-field name="email" label="Email" type="email" :value="$supplier->email" maxlength="150" />
        <x-field name="address" label="Address" type="textarea" :value="$supplier->address" maxlength="1000" />
        @unless ($supplier->exists)
            <x-field name="opening_balance" label="Opening balance" type="number" :value="$supplier->opening_balance" required min="0" step="0.01" hint="What you already owe this supplier. It cannot be changed later." />
        @endunless
        <button type="submit" class="button">Save</button>
        <a class="button button-secondary" href="{{ $supplier->exists ? route('suppliers.show', $supplier) : route('suppliers.index') }}">Cancel</a>
    </form>
@endsection
