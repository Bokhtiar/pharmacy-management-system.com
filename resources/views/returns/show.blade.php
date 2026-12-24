@extends('layouts.app')

@section('title', 'Return '.$return->return_no)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Invoice</dt><dd>@if ($return->sale)<a href="{{ route('sales.show', $return->sale) }}">{{ $return->sale->invoice_no }}</a>@else No invoice @endif</dd></div>
            <div><dt>Date</dt><dd>{{ $return->created_at->format('d M Y, h:i A') }}</dd></div>
            <div><dt>Customer</dt><dd>{{ $return->customer?->full_name ?? 'Walk-in' }}</dd></div>
            <div><dt>By</dt><dd>{{ $return->creator->full_name }}</dd></div>
            <div><dt>Approved by</dt><dd>{{ $return->approver?->full_name ?? '–' }}</dd></div>
            <div><dt>Reason</dt><dd>{{ $return->reason ?? '–' }}</dd></div>
        </dl>
        <div class="actions">
            <a class="button" href="{{ route('returns.receipt', $return) }}" target="_blank" rel="noopener">Print receipt</a>
            @if ($return->exchangeSale)<a class="button button-secondary" href="{{ route('sales.show', $return->exchangeSale) }}">New invoice {{ $return->exchangeSale->invoice_no }}</a>@endif
        </div>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col" class="number">Base units</th><th scope="col">Restocked</th><th scope="col" class="number">Price</th><th scope="col" class="number">Value</th></tr></thead>
            <tbody>
                @foreach ($return->items as $item)
                    <tr><td>{{ $item->medicine->label() }}</td><td>{{ $item->batch->batch_number }}</td><td class="number">{{ $item->qty_returned_base }}</td><td>{{ $item->restock ? 'Yes' : 'No' }}</td><td class="number">{{ $item->unit_refund_price_base }}</td><td class="number">{{ $item->refund_amount }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @include('returns.totals')
    </div>
@endsection
