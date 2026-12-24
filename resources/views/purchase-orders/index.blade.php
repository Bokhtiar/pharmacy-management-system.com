@extends('layouts.app')

@section('title', 'Purchase orders')

@section('content')
    <div class="toolbar">
        <form method="POST" action="{{ route('purchase-orders.low-stock') }}" class="actions">
            @csrf
            <select name="supplier_id" required aria-label="Supplier for the low-stock order">
                <option value="">Select a supplier</option>
                @foreach ($suppliers as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
            <button type="submit" class="button button-secondary">Generate from low stock</button>
        </form>
        <a class="button" href="{{ route('purchase-orders.create') }}">New order</a>
    </div>

    <nav class="tabs" aria-label="Filter by status">
        <a href="{{ route('purchase-orders.index') }}" @if (! request('status')) aria-current="page" @endif>All</a>
        @foreach (\App\Enums\PurchaseOrderStatus::cases() as $status)
            <a href="{{ route('purchase-orders.index', ['status' => $status->value]) }}" @if (request('status') === $status->value) aria-current="page" @endif>{{ ucfirst(strtolower($status->value)) }}</a>
        @endforeach
    </nav>

    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Number</th><th scope="col">Supplier</th><th scope="col">Items</th><th scope="col">Expected</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td><a href="{{ route('purchase-orders.show', $order) }}">{{ $order->po_number }}</a></td>
                        <td>{{ $order->supplier->name }}</td>
                        <td>{{ $order->items_count }}</td>
                        <td>{{ $order->expected_date?->format('d M Y') }}</td>
                        <td><span class="badge">{{ $order->status->value }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5">No purchase orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endsection
