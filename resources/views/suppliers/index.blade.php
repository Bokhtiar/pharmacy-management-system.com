@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
    <div class="toolbar">
        <form method="GET" class="actions" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Supplier name" aria-label="Search suppliers" maxlength="100">
            <button type="submit" class="button button-secondary">Search</button>
        </form>
        <a class="button" href="{{ route('suppliers.create') }}">Add supplier</a>
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">Contact</th><th scope="col">Phone</th><th scope="col" class="number">Due</th></tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td><a href="{{ route('suppliers.show', $supplier) }}">{{ $supplier->name }}</a></td>
                        <td>{{ $supplier->contact_person }}</td>
                        <td>{{ $supplier->phone }}</td>
                        <td class="number">{{ $supplier->current_due }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">No suppliers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $suppliers->links() }}
@endsection
