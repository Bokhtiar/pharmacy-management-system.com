@extends('layouts.app')

@section('title', 'Purchase returns')

@section('content')
    <div class="toolbar">
        <span class="muted">{{ $returns->total() }} returns</span>
        <form method="GET" action="{{ route('purchase-returns.create') }}" class="actions">
            <select name="supplier_id" required aria-label="Supplier">
                <option value="">Select a supplier</option>
                @foreach ($suppliers as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            <button type="submit" class="button">New return</button>
        </form>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Number</th><th scope="col">Supplier</th><th scope="col">Invoice</th><th scope="col">Date</th><th scope="col" class="number">Amount</th></tr></thead>
            <tbody>
                @forelse ($returns as $return)
                    <tr><td><a href="{{ route('purchase-returns.show', $return) }}">{{ $return->return_no }}</a></td><td>{{ $return->supplier->name }}</td><td>{{ $return->purchase?->invoice_no }}</td><td>{{ $return->created_at->format('d M Y') }}</td><td class="number">{{ $return->total_amount }}</td></tr>
                @empty
                    <tr><td colspan="5">No returns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
@endsection
