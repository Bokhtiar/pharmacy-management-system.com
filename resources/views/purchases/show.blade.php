@extends('layouts.app')

@section('title', 'Purchase '.$purchase->invoice_no)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Supplier</dt><dd><a href="{{ route('suppliers.show', $purchase->supplier_id) }}">{{ $purchase->supplier->name }}</a></dd></div>
            <div><dt>Date</dt><dd>{{ $purchase->purchase_date->format('d M Y') }}</dd></div>
            <div><dt>Purchase order</dt><dd>@if ($purchase->purchaseOrder)<a href="{{ route('purchase-orders.show', $purchase->purchaseOrder) }}">{{ $purchase->purchaseOrder->po_number }}</a>@else – @endif</dd></div>
            <div><dt>Entered by</dt><dd>{{ $purchase->creator->full_name }}</dd></div>
            <div><dt>Notes</dt><dd>{{ $purchase->notes ?? '–' }}</dd></div>
        </dl>
        <a class="button button-secondary" href="{{ route('purchase-returns.create', ['purchase_id' => $purchase->id]) }}">Return items</a>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Expiry</th><th scope="col">Quantity</th><th scope="col" class="number">Bonus</th><th scope="col" class="number">Base units</th><th scope="col" class="number">TP</th><th scope="col" class="number">MRP</th><th scope="col" class="number">Discount</th><th scope="col" class="number">VAT</th><th scope="col" class="number">Total</th></tr></thead>
            <tbody>
                @foreach ($purchase->items as $item)
                    <tr>
                        <td>{{ $item->medicine->label() }}</td>
                        <td><a href="{{ route('batches.show', $item->batch) }}">{{ $item->batch->batch_number }}</a></td>
                        <td>{{ $item->batch->expiry_date->format('d M Y') }}</td>
                        <td>{{ $item->qty_in_unit }} {{ $item->unit->unit_name }}</td>
                        <td class="number">{{ $item->bonus_qty_base }}</td><td class="number">{{ $item->total_qty_base }}</td>
                        <td class="number">{{ $item->purchase_price_per_unit }}</td><td class="number">{{ $item->mrp_per_unit }}</td>
                        <td class="number">{{ $item->discount_amount }}</td><td class="number">{{ $item->tax_amount }}</td><td class="number">{{ $item->line_total }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <dl class="totals">
            <dt>Subtotal</dt><dd>{{ $purchase->subtotal }}</dd>
            <dt>Discount</dt><dd>{{ $purchase->discount_amount }}</dd>
            <dt>VAT</dt><dd>{{ $purchase->tax_amount }}</dd>
            <dt>Total</dt><dd>{{ $purchase->grand_total }}</dd>
            <dt>Paid on receipt</dt><dd>{{ $purchase->paid_amount }}</dd>
            <dt>Due on receipt</dt><dd>{{ $purchase->due_amount }}</dd>
        </dl>
    </div>
    @if ($purchase->returns->isNotEmpty())
        <h2>Returns</h2>
        <ul>@foreach ($purchase->returns as $return)<li><a href="{{ route('purchase-returns.show', $return) }}">{{ $return->return_no }}</a>: {{ $return->total_amount }}</li>@endforeach</ul>
    @endif
@endsection
