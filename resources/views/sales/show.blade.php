@extends('layouts.app')

@section('title', 'Invoice '.$sale->invoice_no)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Status</dt><dd>{{ $sale->status->label() }}</dd></div>
            <div><dt>Date</dt><dd>{{ $sale->sold_at->format('d M Y, h:i A') }}</dd></div>
            <div><dt>Customer</dt><dd>{{ $sale->customer?->full_name ?? 'Walk-in' }}</dd></div>
            <div><dt>Cashier</dt><dd>{{ $sale->cashier->full_name }}</dd></div>
            <div><dt>Prescription</dt><dd>@if ($sale->prescription)<a href="{{ route('prescriptions.file', $sale->prescription) }}" target="_blank" rel="noopener">View</a>@else – @endif</dd></div>
        </dl>
        <div class="actions">
            <a class="button" href="{{ route('sales.receipt', $sale) }}" target="_blank" rel="noopener">Receipt</a>
            <a class="button button-secondary" href="{{ route('sales.invoice', $sale) }}" target="_blank" rel="noopener">A4 invoice</a>
            @if (in_array($sale->status, [\App\Enums\SaleStatus::Completed, \App\Enums\SaleStatus::PartialReturn], true))
                @can('pos.create')<a class="button button-secondary" href="{{ route('sales.return', $sale) }}">Return / Exchange</a>@endcan
            @endif
            @if ($sale->status === \App\Enums\SaleStatus::Completed && ! $sale->shift->closed_at)
                @can('pos.void')
                    <button type="button" class="button button-danger" data-open-dialog="void-dialog">Void sale</button>
                @endcan
            @endif
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Quantity</th><th scope="col" class="number">Price</th><th scope="col" class="number">Discount</th><th scope="col" class="number">VAT</th><th scope="col" class="number">Total</th></tr></thead>
            <tbody>
                @foreach ($sale->items as $item)
                    <tr><td>{{ $item->medicine->label() }}</td><td>{{ $item->batch->batch_number }}</td><td>{{ $item->qty_in_unit }} {{ $item->unit->unit_name }}</td><td class="number">{{ $item->unit_price }}</td><td class="number">{{ $item->discount_amount }}</td><td class="number">{{ $item->tax_amount }}</td><td class="number">{{ $item->line_total }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @include('sales.totals')
    </div>

    @if ($sale->returns->isNotEmpty())
        <h2>Returns</h2>
        <ul>@foreach ($sale->returns as $return)<li><a href="{{ route('returns.show', $return) }}">{{ $return->return_no }}</a>: {{ $return->total_return_value }}</li>@endforeach</ul>
    @endif

    <x-dialog id="void-dialog" title="Void {{ $sale->invoice_no }}" :open="$errors->hasAny(['reason', 'void'])">
        <p>The stock goes back, and the payment and any due are cancelled. Give {{ $sale->paid_amount }} back to the customer.</p>
        <form method="POST" action="{{ route('sales.void', $sale) }}">
            @csrf
            <x-field name="reason" label="Reason" required maxlength="500" />
            <button type="submit" class="button button-danger">Void sale</button>
        </form>
    </x-dialog>
@endsection
