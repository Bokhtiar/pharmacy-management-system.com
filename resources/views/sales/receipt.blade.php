@extends('layouts.print')

@section('title', $sale->invoice_no)
@section('body-class', 'receipt')
@section('page-style')
@page { size: {{ (int) $shop->receipt_width_mm }}mm auto; margin: 2mm; } body { width: {{ (int) $shop->receipt_width_mm }}mm; font-size: {{ $shop->receipt_width_mm === 58 ? 10 : 12 }}px; }
@endsection

@section('content')
    <div class="center">
        @if ($shop->logo_url)<img class="logo" src="{{ $shop->logo_url }}" alt="">@endif
        <h1>{{ $shop->pharmacy_name }}</h1>
        <p>{{ $shop->address }}</p>
        <p>Phone: {{ $shop->phone }}</p>
        <p>Drug license: {{ $shop->drug_license_no }}</p>
    </div>
    @if ($sale->status === \App\Enums\SaleStatus::Void)<p class="void">VOID</p>@endif
    <p>Invoice: {{ $sale->invoice_no }}<br>{{ $sale->sold_at->format('d M Y, h:i A') }}<br>Cashier: {{ $sale->cashier->full_name }}@if ($sale->customer)<br>Customer: {{ $sale->customer->full_name }}@endif</p>
    <table class="items">
        <tbody>
            @foreach ($sale->items as $item)
                <tr><td>{{ $item->medicine->label() }}<br>{{ $item->qty_in_unit }} {{ $item->unit->unit_name }} × {{ $item->unit_price }}</td><td class="number">{{ $item->line_total }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @include('sales.totals')
    <p class="center">Amounts in {{ $shop->currency_symbol }}</p>
    @if ($shop->receipt_footer_note)<p class="center">{{ $shop->receipt_footer_note }}</p>@endif
@endsection
