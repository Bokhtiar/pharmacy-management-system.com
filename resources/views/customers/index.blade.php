@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="toolbar">
        <form method="GET" class="actions" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Name or phone" aria-label="Search customers" maxlength="100">
            <label class="check"><input type="checkbox" name="due" value="1" @checked(request('due'))> Due customers only</label>
            <button type="submit" class="button button-secondary">Filter</button>
        </form>
        <a class="button" href="{{ route('customers.create') }}">Add customer</a>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col" class="number">Due</th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td><a href="{{ route('customers.show', $customer) }}">{{ $customer->full_name }}</a></td>
                        <td>{{ $customer->phone }}</td>
                        <td class="number"><span @class(['badge-danger badge' => $customer->current_due > 0])>{{ $customer->current_due }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
@endsection
