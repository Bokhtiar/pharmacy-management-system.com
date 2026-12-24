@extends('layouts.app')

@section('title', 'Returns')

@section('content')
    <div class="toolbar">
        <p class="muted">To return items with an invoice, open the invoice in <a href="{{ route('sales.index') }}">Sales</a>.</p>
        @if ($allowNoInvoice)<a class="button" href="{{ route('returns.no-invoice') }}">Return without invoice</a>@endif
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Number</th><th scope="col">Date</th><th scope="col">Invoice</th><th scope="col">Customer</th><th scope="col">Refund</th><th scope="col">Exchanged for</th><th scope="col" class="number">Value</th><th scope="col" class="number">Money back</th></tr></thead>
            <tbody>
                @forelse ($returns as $return)
                    <tr>
                        <td><a href="{{ route('returns.show', $return) }}">{{ $return->return_no }}</a></td>
                        <td>{{ $return->created_at->format('d M Y, h:i A') }}</td>
                        <td>@if ($return->sale)<a href="{{ route('sales.show', $return->sale) }}">{{ $return->sale->invoice_no }}</a>@else No invoice @endif</td>
                        <td>{{ $return->customer?->full_name ?? 'Walk-in' }}</td><td>{{ $return->refund_method->label() }}</td>
                        <td>@if ($return->exchangeSale)<a href="{{ route('sales.show', $return->exchangeSale) }}">{{ $return->exchangeSale->invoice_no }}</a>@endif</td>
                        <td class="number">{{ $return->total_return_value }}</td><td class="number">{{ $return->cash_refunded }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No returns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $returns->links() }}
@endsection
