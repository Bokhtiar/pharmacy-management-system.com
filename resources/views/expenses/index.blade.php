@extends('layouts.app')

@section('title', 'Expenses')

@section('content')
    <div class="toolbar">
        <strong>Total: {{ $total }}</strong>
        <div class="actions">
            <button type="button" class="button button-secondary" data-open-dialog="category-dialog">Categories</button>
            <a class="button" href="{{ route('expenses.create') }}">Add expense</a>
        </div>
    </div>
    <form method="GET" class="card inline-form">
        <x-field name="month" label="Month" type="month" :value="$month" />
        <x-select name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="request('category_id')" placeholder="All" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Category</th><th scope="col">Description</th><th scope="col">Paid by</th><th scope="col" class="number">Amount</th><th scope="col">Entered by</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_date->format('d M Y') }}</td><td>{{ $expense->category->name }}</td><td>{{ $expense->description }}</td>
                        <td>{{ $expense->payment_method->label() }}{{ $expense->shift_id ? ' (drawer)' : '' }}</td><td class="number">{{ $expense->amount }}</td><td>{{ $expense->creator->full_name }}</td>
                        <td>
                            <div class="actions">
                                @if ($expense->receipt_url)<a class="button button-secondary" href="{{ route('expenses.receipt', $expense) }}" target="_blank" rel="noopener">Receipt</a>@endif
                                <a class="button button-secondary" href="{{ route('expenses.edit', $expense) }}">Edit</a>
                                <x-delete-button :action="route('expenses.destroy', $expense)" confirm="Delete this expense?" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No expenses in this month.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $expenses->links() }}

    <x-dialog id="category-dialog" title="Expense categories" :open="$errors->has('name')">
        @foreach ($categories as $category)
            <div class="held-row">
                <form method="POST" action="{{ route('expense-categories.update', $category) }}" class="actions">
                    @csrf
                    @method('PUT')
                    <input name="name" value="{{ $category->name }}" required maxlength="80" aria-label="Category name">
                    <button type="submit" class="button button-secondary">Rename</button>
                </form>
                @if ($category->expenses_count === 0)<x-delete-button :action="route('expense-categories.destroy', $category)" :confirm="'Delete '.$category->name.'?'" />@endif
            </div>
        @endforeach
        <form method="POST" action="{{ route('expense-categories.store') }}">
            @csrf
            <x-field name="name" label="New category" required maxlength="80" />
            <button type="submit" class="button">Add</button>
        </form>
    </x-dialog>
@endsection
