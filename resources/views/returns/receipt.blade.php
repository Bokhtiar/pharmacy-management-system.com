@extends('layouts.print')

@section('title', $return->return_no)
@section('body-class', 'receipt')
@section('page-style')
@page { size: {{ (int) $shop->receipt_width_mm }}mm auto; margin: 2mm; } body { width: {{ (int) $shop->receipt_width_mm }}mm; font-size: {{ $shop->receipt_width_mm === 58 ? 10 : 12 }}px; }
@endsection

@section('content')
    <div class="center">
        <h1>{{ $shop->pharmacy_name }}</h1>
        <p>{{ $shop->address }}</p>
        <p>Phone: {{ $shop->phone }}</p>
        <p><strong>{{ $return->exchangeSale ? 'EXCHANGE' : 'RETURN' }}</strong></p>
    </div>
    <p>{{ $return->return_no }}<br>{{ $return->created_at->format('d M Y, h:i A') }}@if ($return->sale)<br>Invoice: {{ $return->sale->invoice_no }}@endif<br>By: {{ $return->creator->full_name }}</p>
    <p><strong>Returned</strong></p>
    <table class="items">
        @foreach ($return->items as $item)
            <tr><td>{{ $item->medicine->label() }}<br>{{ $item->qty_returned_base }} {{ $item->medicine->base_unit_name }}</td><td class="number">-{{ $item->refund_amount }}</td></tr>
        @endforeach
    </table>
    @if ($return->exchangeSale)
        <p><strong>New medicines ({{ $return->exchangeSale->invoice_no }})</strong></p>
        <table class="items">
            @foreach ($return->exchangeSale->items as $item)
                <tr><td>{{ $item->medicine->label() }}<br>{{ $item->qty_in_unit }} {{ $item->unit->unit_name }} × {{ $item->unit_price }}</td><td class="number">{{ $item->line_total }}</td></tr>
            @endforeach
        </table>
    @endif
    @include('returns.totals')
    <p class="center">Amounts in {{ $shop->currency_symbol }}</p>
@endsection
