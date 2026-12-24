@extends('layouts.app')

@section('title', $order->po_number)

@section('content')
    @php($status = $order->status)
    <div class="card">
        <dl class="details">
            <div><dt>Supplier</dt><dd><a href="{{ route('suppliers.show', $order->supplier_id) }}">{{ $order->supplier->name }}</a></dd></div>
            <div><dt>Status</dt><dd>{{ $status->value }}</dd></div>
            <div><dt>Expected</dt><dd>{{ $order->expected_date?->format('d M Y') ?? '–' }}</dd></div>
            <div><dt>Created by</dt><dd>{{ $order->creator->full_name }}</dd></div>
            <div><dt>Notes</dt><dd>{{ $order->notes ?? '–' }}</dd></div>
        </dl>
        <div class="actions">
            @if ($status === \App\Enums\PurchaseOrderStatus::Draft)
                <a class="button button-secondary" href="{{ route('purchase-orders.edit', $order) }}">Edit</a>
                <form method="POST" action="{{ route('purchase-orders.send', $order) }}">@csrf @method('PATCH')<button type="submit" class="button">Mark as sent</button></form>
            @endif
            @if (in_array($status, [\App\Enums\PurchaseOrderStatus::Sent, \App\Enums\PurchaseOrderStatus::Partial], true))
                <a class="button" href="{{ route('purchases.create', ['purchase_order_id' => $order->id]) }}">Receive stock</a>
            @endif
            @if (in_array($status, [\App\Enums\PurchaseOrderStatus::Draft, \App\Enums\PurchaseOrderStatus::Sent], true))
                <form method="POST" action="{{ route('purchase-orders.cancel', $order) }}" data-confirm="Cancel {{ $order->po_number }}?">@csrf @method('PATCH')<button type="submit" class="button button-danger">Cancel order</button></form>
            @endif
        </div>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Unit</th><th scope="col" class="number">Ordered</th><th scope="col" class="number">Received</th><th scope="col" class="number">Estimated price</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr><td>{{ $item->medicine->label() }}</td><td>{{ $item->unit->unit_name }}</td><td class="number">{{ $item->qty_ordered }}</td><td class="number">{{ $item->qty_received }}</td><td class="number">{{ $item->estimated_unit_price }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($order->purchases->isNotEmpty())
        <h2>Received invoices</h2>
        <ul>@foreach ($order->purchases as $purchase)<li><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a> ({{ $purchase->purchase_date->format('d M Y') }})</li>@endforeach</ul>
    @endif
@endsection
