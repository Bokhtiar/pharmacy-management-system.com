@extends('layouts.app')

@section('title', $return->return_no)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Supplier</dt><dd><a href="{{ route('suppliers.show', $return->supplier_id) }}">{{ $return->supplier->name }}</a></dd></div>
            <div><dt>Invoice</dt><dd>@if ($return->purchase)<a href="{{ route('purchases.show', $return->purchase) }}">{{ $return->purchase->invoice_no }}</a>@else – @endif</dd></div>
            <div><dt>Date</dt><dd>{{ $return->created_at->format('d M Y, h:i A') }}</dd></div>
            <div><dt>By</dt><dd>{{ $return->creator->full_name }}</dd></div>
            <div><dt>Reason</dt><dd>{{ $return->reason }}</dd></div>
        </dl>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col" class="number">Base units</th><th scope="col" class="number">Cost</th><th scope="col" class="number">Total</th></tr></thead>
            <tbody>
                @foreach ($return->items as $item)
                    <tr><td>{{ $item->medicine->label() }}</td><td>{{ $item->batch->batch_number }}</td><td class="number">{{ $item->qty_base }}</td><td class="number">{{ $item->unit_cost_base }}</td><td class="number">{{ $item->line_total }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <dl class="totals"><dt>Total</dt><dd>{{ $return->total_amount }}</dd></dl>
    </div>
@endsection
