@extends('layouts.app')

@section('title', $expense->exists ? 'Edit expense' : 'Add expense')

@section('content')
    <form method="POST" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @if ($expense->exists)
            @method('PUT')
        @endif
        <x-select create="expense-categories" name="category_id" label="Category" :options="$categories" :value="$expense->category_id" required placeholder="Select" />
        <x-field name="amount" label="Amount" type="number" :value="$expense->amount" required min="0.01" step="0.01" />
        <x-select name="payment_method" label="Paid by" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forExpenses())" :value="$expense->payment_method?->value" required />
        <x-checkbox name="from_drawer" label="Cash is taken from my cash drawer" :checked="$expense->shift_id !== null" />
        <x-field name="expense_date" label="Date" type="date" :value="$expense->expense_date?->format('Y-m-d')" required :max="today()->format('Y-m-d')" />
        <x-field name="description" label="Description" type="textarea" :value="$expense->description" required maxlength="1000" />
        <x-field name="receipt" label="Receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" hint="Image or PDF, up to 2 MB." />
        <button type="submit" class="button">Save</button>
        <a class="button button-secondary" href="{{ route('expenses.index') }}">Cancel</a>
    </form>
@endsection
