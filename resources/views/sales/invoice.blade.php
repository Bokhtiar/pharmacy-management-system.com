@extends('layouts.print')

@section('title', $sale->invoice_no)
@section('body-class', 'a4')
@section('page-style', '@page { size: A4; margin: 15mm; }')

@section('content')
    <header>
        <div>
            @if ($shop->logo_url)<img class="logo" src="{{ $shop->logo_url }}" alt="">@endif
            <h1>{{ $shop->pharmacy_name }}</h1>
            <p>{{ $shop->address }}</p>
            <p>Phone: {{ $shop->phone }} @if ($shop->email) · {{ $shop->email }} @endif</p>
            <p>Drug license: {{ $shop->drug_license_no }}</p>
        </div>
        <div>
            <h1>Invoice</h1>
            <p>{{ $sale->invoice_no }}</p>
            <p>{{ $sale->sold_at->format('d M Y, h:i A') }}</p>
            <p>Customer: {{ $sale->customer?->full_name ?? 'Walk-in' }} {{ $sale->customer?->phone }}</p>
            <p>Cashier: {{ $sale->cashier->full_name }}</p>
        </div>
    </header>
    @if ($sale->status === \App\Enums\SaleStatus::Void)<p class="void">VOID</p>@endif
    <table class="items">
        <thead><tr><th>Medicine</th><th>Batch</th><th>Expiry</th><th>Quantity</th><th class="number">Price</th><th class="number">Discount</th><th class="number">VAT</th><th class="number">Total</th></tr></thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr><td>{{ $item->medicine->label() }}</td><td>{{ $item->batch->batch_number }}</td><td>{{ $item->batch->expiry_date->format('M Y') }}</td><td>{{ $item->qty_in_unit }} {{ $item->unit->unit_name }}</td><td class="number">{{ $item->unit_price }}</td><td class="number">{{ $item->discount_amount }}</td><td class="number">{{ $item->tax_amount }}</td><td class="number">{{ $item->line_total }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @include('sales.totals')
    <p>Amounts in {{ $shop->currency_symbol }}. {{ $shop->receipt_footer_note }}</p>
@endsection
